<?php

namespace App\Http\Controllers\Educational\Evaluation;

use App\Enums\EvaluatorType;
use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Evaluation\Evaluation;
use App\Models\Educational\Evaluation\EvaluationForm;
use App\Models\Educational\Evaluation\EvaluationScore;
use App\Models\Educational\Teacher\Teacher;
use App\Traits\HasAcademicPeriodFilters;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class EvaluationDashboardController extends Controller implements HasMiddleware
{
    use HasAcademicPeriodFilters;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:evaluations.evaluations.view', only: ['dashboard', 'analytics']),
        ];
    }

    public function dashboard(Request $request)
    {
        $request = $this->setDefaultAcademicPeriodFilters($request);
        $academicYearId = $request->academic_year_id ? (int) $request->academic_year_id : null;
        $semesterId = $request->semester_id ? (int) $request->semester_id : null;

        $cacheKey = 'evaluation_dashboard_data_'.($academicYearId ?? 'all').'_'.($semesterId ?? 'all');

        \App\Services\CacheHelper::registerKey('evaluation_dashboard_keys', $cacheKey);

        $evaluationData = Cache::remember($cacheKey, 3600, function () use ($academicYearId, $semesterId) {

            $query = Evaluation::query()->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id');
            if ($academicYearId) {
                $query->where('academic_year_id', $academicYearId);
            }
            if ($semesterId) {
                $query->where('semester_id', $semesterId);
            }

            $query_EvaluationForm = EvaluationForm::where('academic_year_id', $academicYearId)->where('semester_id', $semesterId);

            // ✅ total all  limit response
            $total_students_form = (clone $query_EvaluationForm)->sum('response_limit');

            // ✅ teachers count per teacher
            $total_teachers_have_form = (clone $query_EvaluationForm)
                ->join('evaluation_form_teachers', 'evaluation_forms.id', '=', 'evaluation_form_teachers.form_id')
                ->select('evaluation_form_teachers.teacher_id')->groupBy('evaluation_form_teachers.teacher_id')->get()->count();

            // total all teacher in db in school
            $total_teachers = Teacher::count();

            $management_stats = (clone $query_EvaluationForm)->where('evaluator_type', EvaluatorType::MANAGEMENT)->sum('response_limit');
            $student_stats = (clone $query_EvaluationForm)->where('evaluator_type', EvaluatorType::STUDENT)->sum('response_limit');

            $managementEvaluations = (clone $query)->where('evaluation_forms.evaluator_type', EvaluatorType::MANAGEMENT)->get();

            $totalEvaluationsManagement = $managementEvaluations->sum(function ($evaluation) {
                $teacherCount = DB::table('evaluation_form_teachers')->where('form_id', $evaluation->form_id)->count();

                return $teacherCount > 0 ? 1 / $teacherCount : 0;
            });
            $totalEvaluationsManagement = ceil($totalEvaluationsManagement);

            $studentEvaluations = (clone $query)->where('evaluation_forms.evaluator_type', EvaluatorType::STUDENT)->get();
            $totalEvaluationsStudent = $studentEvaluations->sum(function ($evaluation) {
                $teacherCount = DB::table('evaluation_form_teachers')->where('form_id', $evaluation->form_id)->count();

                return $teacherCount > 0 ? 1 / $teacherCount : 0;
            });
            $totalEvaluationsStudent = ceil($totalEvaluationsStudent);

            $shiftStats = (clone $query)
                ->select('evaluation_forms.study_shift_id', DB::raw('count(*) as total'))
                ->with('studyShift')
                ->groupBy('evaluation_forms.study_shift_id')
                ->get();
            $total_teacher_stats = (clone $query)
                ->select('evaluations.teacher_id', DB::raw('count(*) as total'))
                ->groupBy('evaluations.teacher_id')
                ->get();

            $total_student_limit = (clone $query)
                ->where('evaluator_type', EvaluatorType::STUDENT)
                ->join('evaluation_form_teachers', 'evaluation_forms.id', '=', 'evaluation_form_teachers.form_id')
                ->select('evaluation_form_teachers.form_id', DB::raw('COUNT(*) as total'))
                ->groupBy('evaluation_form_teachers.form_id')
                ->get();

            // ── Per-teacher weighted average calculation ──
            // Step 1: Student average score per teacher
            $studentAvgs = (clone $query)
                ->where('evaluation_forms.evaluator_type', EvaluatorType::STUDENT)
                ->join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
                ->select('evaluations.teacher_id', DB::raw('AVG(evaluation_scores.score) as student_avg'))
                ->groupBy('evaluations.teacher_id')
                ->pluck('student_avg', 'teacher_id');

            // Step 2: Management average score per teacher
            $managementAvgs = (clone $query)
                ->where('evaluation_forms.evaluator_type', EvaluatorType::MANAGEMENT)
                ->join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
                ->select('evaluations.teacher_id', DB::raw('AVG(evaluation_scores.score) as management_avg'))
                ->groupBy('evaluations.teacher_id')
                ->pluck('management_avg', 'teacher_id');

            // ── ជំហានទី ១: ទាញយកគ្រូទាំងអស់ដែលត្រូវបានវាយតម្លៃមកគណនាពិន្ទុ Weighted Average ──────
            $evaluatedTeachers = (clone $query)
                ->select('evaluations.teacher_id', DB::raw('count(DISTINCT evaluations.id) as total_evaluations'))
                ->with('teacher.userInformation:id,first_name,last_name,latin_first_name,latin_last_name,avatar')
                ->groupBy('evaluations.teacher_id')
                ->get()
                ->map(function ($item) use ($studentAvgs, $managementAvgs) {
                    $studentAvg = (float) ($studentAvgs[$item->teacher_id] ?? 0);
                    $managementAvg = (float) ($managementAvgs[$item->teacher_id] ?? 0);

                    // គណនាពិន្ទុ Weighted ពិតប្រាកដនៅទីនេះ
                    $item->avg_score = round(
                        EvaluationScore::calculateWeightedAverage($studentAvg, $managementAvg),
                        2
                    );

                    $item->grade = EvaluationScore::getScoreTeacher($item->avg_score);
                    $item->grade_color = EvaluationScore::getGradeColor($item->avg_score);

                    return $item;
                });

            // ស្វែងរកតែគ្រូដែលមានពិន្ទុធំជាង ០ ដើម្បីកុំឱ្យទិន្នន័យទទេរញ៉េរញ៉ៃ
            $validEvaluations = $evaluatedTeachers->filter(fn ($t) => $t->avg_score > 0);

            // ── ជំហានទី ២: ធ្វើការ Sort នៅក្នុង PHP Collection វិញ ដើម្បីទទួលបានលទ្ធផលត្រឹមត្រូវ ១០០% ──────

            // Top 3 (តម្រៀបពីធំទៅតូច រួចយក ៣ នាក់)
            $teacherStats = $validEvaluations->sortByDesc('avg_score')->take(3)->values();

            // Bottom 3 — គ្រូដែលមានពិន្ទុ Weighted ទាបជាងគេ (Sort ពីតូចទៅធំ)
            $teacherStatsUn = $validEvaluations->sortBy('avg_score')->take(3)->values();

            $departmentStats = (clone $query)
                ->join('teachers', 'evaluations.teacher_id', '=', 'teachers.id')
                ->join('departments', 'teachers.departments_id', '=', 'departments.id')
                ->select(
                    'departments.name as department_name',
                    DB::raw('count(DISTINCT teachers.id) as total_teachers')
                )
                ->groupBy('departments.id', 'departments.name')
                ->get();

            // ទាញទិន្នន័យសង្ខេបតាម year_level (ឆ្នាំទី១ ដល់ ឆ្នាំទី៤)
            $dbData = DB::table('evaluation_forms')
                ->where('evaluation_forms.academic_year_id', $academicYearId)
                ->where('evaluation_forms.semester_id', $semesterId)
                ->where('evaluation_forms.evaluator_type', EvaluatorType::STUDENT)
                ->select(
                    'evaluation_forms.year_level',
                    DB::raw('SUM(DISTINCT evaluation_forms.response_limit) as total_student'),
                    DB::raw('COUNT(evaluations.id) as joined_student')
                )
                ->leftJoin('evaluations', 'evaluations.form_id', '=', 'evaluation_forms.id')
                ->whereIn('evaluation_forms.year_level', [1, 2, 3, 4])
                ->groupBy('evaluation_forms.year_level')
                ->get()
                ->keyBy('year_level');

            // ២. បង្កើត Loop ឆ្នាំទី ១ ដល់ ៤ ជានិច្ច
            $years = [1, 2, 3, 4];
            $yearSummary = collect($years)->map(function ($year) use ($dbData) {
                $dataForYear = $dbData->get($year);

                return [
                    'year' => $year,
                    'total_student' => $dataForYear ? (int) $dataForYear->total_student : 0,
                    'joined_student' => $dataForYear ? (int) $dataForYear->joined_student : 0,
                ];
            })->values()->toArray();

            return [
                'stats' => [
                    'totalEvaluationsManagement' => $totalEvaluationsManagement,
                    'totalEvaluationsStudent' => $totalEvaluationsStudent,
                    'shiftStats' => $shiftStats,
                    'teacherStats' => $teacherStats,
                    'teacherStatsUn' => $teacherStatsUn,
                    'departmentStats' => $departmentStats,
                ],
                'limit' => $total_students_form,
                'total_teachers' => $total_teachers,
                'total_teachers_have_form' => $total_teachers_have_form,
                'management_limit' => $management_stats,
                'student_limit' => $student_stats,
                'yearSummary' => $yearSummary,
            ];
        });

        $academicYears = AcademicYear::getCachedList();
        $semesters = $academicYearId ? Semester::getCachedList($academicYearId) : [];

        return Inertia::render('Educational/Evaluation/Dashboard', [
            'stats' => Inertia::defer(fn () => $evaluationData['stats']),
            'filters' => [
                'academic_year_id' => $academicYearId,
                'semester_id' => $semesterId,
            ],
            'limit' => $evaluationData['limit'],
            'total_teachers' => $evaluationData['total_teachers'],
            'total_teachers_have_form' => $evaluationData['total_teachers_have_form'],
            'management_limit' => $evaluationData['management_limit'],
            'student_limit' => $evaluationData['student_limit'],
            'academicYears' => $academicYears,
            'semesters' => $semesters,
            'yearSummary' => Inertia::defer(fn () => $evaluationData['yearSummary']),
        ]);
    }

    public function analytics(Request $request)
    {
        // 1. Average score per criteria
        $criteriaStats = DB::table('evaluation_scores')
            ->join('evaluation_criteria', 'evaluation_scores.criteria_id', '=', 'evaluation_criteria.id')
            ->select('evaluation_criteria.id', 'evaluation_criteria.code', 'evaluation_criteria.question', DB::raw('AVG(evaluation_scores.score) as avg_score'))
            ->groupBy('evaluation_criteria.id', 'evaluation_criteria.code', 'evaluation_criteria.question')
            ->get();

        // 2. Teacher rankings (Top 10)
        $teacherRankings = DB::table('evaluations')
            ->join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
            ->join('teachers', 'evaluations.teacher_id', '=', 'teachers.id')
            ->join('user_information', 'teachers.user_information_id', '=', 'user_information.id')
            ->select(
                'teachers.id',
                'user_information.first_name',
                'user_information.last_name',
                'user_information.latin_first_name',
                'user_information.latin_last_name',
                'user_information.avatar',
                DB::raw('AVG(evaluation_scores.score) as avg_score'),
                DB::raw('count(DISTINCT evaluations.id) as total_reviews')
            )
            ->groupBy(
                'teachers.id',
                'user_information.id',
                'user_information.first_name',
                'user_information.last_name',
                'user_information.latin_first_name',
                'user_information.latin_last_name',
                'user_information.avatar'
            )
            ->orderBy('avg_score', 'desc')
            ->take(10)
            ->get();

        // 3. Monthly Trend (Total evaluations over 12 months)
        $monthlyTrend = DB::table('evaluations')
            ->select(DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'), DB::raw('count(*) as total'))
            ->groupBy('month')
            ->orderBy('month', 'asc')
            ->take(12)
            ->get();

        // 4. Academic Year Summary
        $academicYearStats = DB::table('evaluations')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->join('academic_years', 'evaluation_forms.academic_year_id', '=', 'academic_years.id')
            ->select('academic_years.name', DB::raw('count(*) as total'))
            ->groupBy('academic_years.id', 'academic_years.name')
            ->get();

        return Inertia::render('Educational/Evaluation/Reports/Analytics', [
            'criteriaStats' => $criteriaStats,
            'teacherStats' => $teacherRankings,
            'monthlyTrend' => $monthlyTrend,
            'academicYearStats' => $academicYearStats,
        ]);
    }
}
