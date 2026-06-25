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

        $query = Evaluation::query()->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id');
        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        }
        if ($request->semester_id) {
            $query->where('semester_id', $request->semester_id);
        }

        $query_EvaluationForm = EvaluationForm::where('academic_year_id', $request->academic_year_id)->where('semester_id', $request->semester_id);

        // ✅ total all  limit response
        $total_students_form = (clone $query_EvaluationForm)->sum('response_limit');

        // ✅ teachers count per teacher
        $total_teachers_have_form = (clone $query_EvaluationForm)
            ->join('evaluation_form_teachers', 'evaluation_forms.id', '=', 'evaluation_form_teachers.form_id')
            ->select('evaluation_form_teachers.teacher_id')->groupBy('evaluation_form_teachers.teacher_id')->get()->count();

        // total all teacher in db in scholl     total_teachers_have_form / total_teachers_form
        $total_teachers = Teacher::count();

        $management_stats = (clone $query_EvaluationForm)->where('evaluator_type', EvaluatorType::MANAGEMENT)->sum('response_limit');
        $student_stats = (clone $query_EvaluationForm)->where('evaluator_type', EvaluatorType::STUDENT)->sum('response_limit');

        $getStats = function () use ($query) {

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

            // ── ១. ទាញយកគ្រូទាំងអស់ដែលត្រូវបានវាយតម្លៃមកគណនាពិន្ទុ Weighted ──────
            $evaluatedTeachers = (clone $query)
                ->select('evaluations.teacher_id', DB::raw('count(DISTINCT evaluations.id) as total_evaluations'))
                ->with('teacher.userInformation:id,first_name,last_name,latin_first_name,latin_last_name,avatar')
                ->groupBy('evaluations.teacher_id')
                ->get()
                ->map(function ($item) use ($studentAvgs, $managementAvgs) {
                    $studentAvg = (float) ($studentAvgs[$item->teacher_id] ?? 0);
                    $managementAvg = (float) ($managementAvgs[$item->teacher_id] ?? 0);

                    // គណនាពិន្ទុ Weighted Average ពិតប្រាកដ
                    $item->avg_score = round(
                        EvaluationScore::calculateWeightedAverage($studentAvg, $managementAvg),
                        2
                    );

                    $item->grade = EvaluationScore::getScoreTeacher($item->avg_score);
                    $item->grade_color = EvaluationScore::getGradeColor($item->avg_score);

                    return $item;
                });

            // ស្វែករកតែគ្រូដែលមានពិន្ទុធំជាង ០ ដើម្បីកុំឱ្យជាប់គ្រូដែលមិនទាន់មានការវាយតម្លៃ
            $validEvaluations = $evaluatedTeachers->filter(fn ($t) => $t->avg_score > 0);

            // ── ២. ធ្វើការ Sort និងទាញយក Top 3 / Bottom 3 ពី PHP Collection ──────

            // Top 3 — គ្រូដែលមានពិន្ទុ Weighted ខ្ពស់ជាងគេ (Sort ពីធំទៅតូច)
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

            return [
                // count អ្នវាយតម្លែ
                'totalEvaluationsManagement' => $totalEvaluationsManagement,
                'totalEvaluationsStudent' => $totalEvaluationsStudent,

                //
                'shiftStats' => $shiftStats,
                'teacherStats' => $teacherStats,
                'teacherStatsUn' => $teacherStatsUn,
                'departmentStats' => $departmentStats,
            ];
        };

        $academicYears = AcademicYear::getCachedList();
        $semesters = $request->academic_year_id ? Semester::getCachedList($request->academic_year_id) : [];

        // ទាញទិន្នន័យសង្ខេបតាម year_level (ឆ្នាំទី១ ដល់ ឆ្នាំទី៤)
        // ១. ទាញទិន្នន័យពី Database ធម្មតា (រក្សាទុកកូដចាស់របស់បង)
        $dbData = DB::table('evaluation_forms')
            ->where('evaluation_forms.academic_year_id', $request->academic_year_id)
            ->where('evaluation_forms.semester_id', $request->semester_id)
            ->where('evaluation_forms.evaluator_type', EvaluatorType::STUDENT) // ថែមត្រង់កន្លែងនេះបង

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
        });

        return Inertia::render('Educational/Evaluation/Dashboard', [
            'stats' => Inertia::defer($getStats),
            'filters' => [
                'academic_year_id' => $request->academic_year_id ? (int) $request->academic_year_id : null,
                'semester_id' => $request->semester_id ? (int) $request->semester_id : null,
            ],
            'limit' => $total_students_form,
            'total_teachers' => $total_teachers,
            'total_teachers_have_form' => $total_teachers_have_form,
            'management_limit' => $management_stats,
            'student_limit' => $student_stats,
            'academicYears' => $academicYears,
            'semesters' => $semesters,
            'yearSummary' => $yearSummary,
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
