<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Educational\Evaluation\Evaluation;
use App\Models\Educational\Evaluation\EvaluationForm;
use App\Models\Educational\Score\Score;
use App\Models\Educational\Score\ScoreGradeSetting;
use App\Traits\HasAcademicPeriodFilters;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardStudentController extends Controller implements HasMiddleware
{
    use HasAcademicPeriodFilters;

    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            new Middleware('role:Student'),
        ];
    }

    public function index(\Illuminate\Http\Request $request)
    {
        $request = $this->setDefaultAcademicPeriodFilters($request);

        // ប្រើ dd() ឬ return $request->all() ដើម្បីមើលទិន្នន័យ
        // dd($request->all());

        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (! $user || ! $user->student) {
            abort(403, 'Student record not found');
        }
        $student = $user->student()->with(['userInformation:id,first_name,last_name,gender,user_id,avatar'])->first();
        $enrollmentHistory = $student->enrollments()
            ->whereHas('curriculum')
            ->with(['curriculum.academicYear', 'curriculum.semester'])
            ->get()
            ->map(fn ($e) => [
                'academic_year_id' => $e->curriculum->academic_year_id ?? null,
                'academic_year_name' => $e->curriculum->academicYear->name ?? 'N/A',
                'semester_id' => $e->curriculum->semester_id ?? null,
                'semester_name' => $e->curriculum->semester->name ?? 'N/A',
                'year_level' => $e->curriculum->year_level ?? 'N/A',
            ])
            ->filter(fn ($i) => ! is_null($i['academic_year_id']))
            ->unique(fn ($i) => $i['academic_year_id'].$i['semester_id'].$i['year_level'])
            ->values();
        $filters = [
            'academic_year_id' => $request->has('academic_year_id') ? (int) $request->input('academic_year_id') : null,
            'semester_id' => $request->has('semester_id') ? (int) $request->input('semester_id') : null,
            'year_level' => $request->has('year_level') ? (int) $request->input('year_level') : null,
        ];

        $allAYs = \App\Models\Educational\Calendar\AcademicYear::getCachedList();
        $allSemesters = \App\Models\Educational\Calendar\Semester::getCachedList();
        $aySemesters = $filters['academic_year_id'] ? $allSemesters->where('academic_year_id', $filters['academic_year_id'])->sortBy('id')->values() : collect();

        $options = [
            'history' => $enrollmentHistory,
            'academicYears' => $allAYs->map(fn ($ay) => ['id' => $ay->id, 'name' => $ay->name])->values(),
            'semesters' => $aySemesters->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
        ];

        $enrollmentQuery = $student->enrollments()
            ->whereHas('curriculum')
            ->with([
                'curriculum.majorDegreeLevel.major:id,name,department_id',
                'curriculum.majorDegreeLevel.degreeLevel:id,name',
                'curriculum.majorDegreeLevel.major.department.faculty:id,name',
                'curriculum.studyShift:id,name',
                'curriculum.academicYear:id,name',
                'curriculum.semester:id,name',
                'curriculum.generation:id,generations as name',
                'curriculum.subjects:id,name',
                'curriculum.curriculumSubjects.teacher.userInformation',
            ]);

        if ($filters['academic_year_id'] && $filters['semester_id']) {
            $enrollmentQuery->whereHas('curriculum', function ($q) use ($filters) {
                $q->where('academic_year_id', $filters['academic_year_id'])
                    ->where('semester_id', $filters['semester_id']);
                if ($filters['year_level']) {
                    $q->where('year_level', $filters['year_level']);
                }
            });
            $selectedEnrollments = $enrollmentQuery->get();
        } else {
            $latest = $student->latestEnrollment()
                ->whereHas('curriculum')
                ->first();

            if ($latest && $latest->curriculum) {
                $filters['academic_year_id'] = $latest->curriculum->academic_year_id;
                $filters['semester_id'] = $latest->curriculum->semester_id;
                $filters['year_level'] = $latest->curriculum->year_level;

                $enrollmentQuery->whereHas('curriculum', function ($q) use ($filters) {
                    $q->where('academic_year_id', $filters['academic_year_id'])
                        ->where('semester_id', $filters['semester_id'])
                        ->where('year_level', $filters['year_level']);
                });
                $selectedEnrollments = $enrollmentQuery->get();
            } else {
                $selectedEnrollments = collect();
            }
        }

        if ($selectedEnrollments->isEmpty()) {
            return Inertia::render('students/DashboardStudent', [
                'data' => ['student' => $student, 'enrollmentsData' => []],
                'options' => $options,
                'filters' => $filters,
            ]);
        }

        // ── Defer Heavy Queries ──
        $getDeferredData = function () use ($student, $selectedEnrollments, $filters) {
            $userId = auth()->id();
            $cacheKey = "student_dashboard_{$userId}_".($filters['academic_year_id'] ?? 'default').'_'.($filters['semester_id'] ?? 'default').'_'.($filters['year_level'] ?? 'default');

            \App\Services\CacheHelper::registerKey("student_dashboard_{$userId}_keys", $cacheKey);

            return \Illuminate\Support\Facades\Cache::remember($cacheKey, 2592000, function () use ($student, $selectedEnrollments) {
                $enrollmentsData = [];

                foreach ($selectedEnrollments as $selectedEnrollment) {
                    // ── Evaluation Status ──
                    $needsEvaluation = false;
                    $evaluationSlug = null;
                    $userId = auth()->id();
                    $semId = $selectedEnrollment->curriculum->semester_id;
                    $academicYearId = $selectedEnrollment->curriculum->academic_year_id;

                    $activeForm = EvaluationForm::getActiveForm($academicYearId, $semId, $selectedEnrollment);

                    if ($activeForm) {
                        $evaluationSlug = $activeForm->slug;
                        $teachersInSem = Score::where('student_enrollment_id', $selectedEnrollment->id)
                            ->pluck('teacher_id')
                            ->filter()->unique()->toArray();

                        if (empty($teachersInSem)) {
                            $teachersInSem = \App\Models\Educational\Curriculum\CurriculumSubject::where('curriculum_id', $selectedEnrollment->curriculum_id)
                                ->pluck('teacher_id')->filter()->unique()->toArray();
                        }

                        if (! empty($teachersInSem)) {
                            $needsEvaluation = ! $activeForm->isCompletedByStudent($userId, $teachersInSem);
                        } else {
                            $needsEvaluation = true;
                        }
                    }

                    // Scores
                    $rawScores = Score::with(['teacher.userInformation'])
                        ->where('student_enrollment_id', $selectedEnrollment->id)
                        ->get();
                    $scoresGrouped = $rawScores->groupBy('subject_id');
                    $scores = $scoresGrouped->map(fn ($g) => $g->sum('score'));

                    $totalSubjects = $selectedEnrollment->curriculum->subjects->count();
                    $subjectsWithScoresCount = $scores->count();
                    $isScoresComplete = ($totalSubjects > 0 && $subjectsWithScoresCount >= $totalSubjects);

                    $hideScores = false;
                    $showEvaluationButton = false;
                    $disableEvaluationButton = false;
                    $noEvaluationForm = ! $activeForm;

                    // ── គន្លឹះដោះស្រាយ៖ បើគ្មាន Form វាយតម្លៃ ឬ និស្សិតបានវាយតម្លៃរួចរាល់ហើយ ──
                    if ($noEvaluationForm || ! $needsEvaluation) {
                        $hideScores = false;             // បង្ហាញពិន្ទុជានិច្ច មិនខ្វល់ថាចេញគ្រប់ ឬអត់ទេ
                        $showEvaluationButton = false;   // លាក់ប៊ូតុងវាយតម្លៃចេញ
                        $disableEvaluationButton = false;
                    } else {
                        // ករណីនេះមានន័យថា មាន Form ផង និង និស្សិតមិនទាន់បានវាយតម្លៃផង ($needsEvaluation == true)
                        $hideScores = true;              // ត្រូវលាក់ពិន្ទុទុកសិន
                        $showEvaluationButton = true;    // បង្ហាញប៊ូតុងឱ្យទៅវាយតម្លៃ

                        if (! $isScoresComplete) {
                            // បើពិន្ទុមិនទាន់ចេញគ្រប់គ្រាន់ មិនទាន់អនុញ្ញាតឱ្យចុចវាយតម្លៃឡើយ
                            $disableEvaluationButton = true;
                        } else {
                            // បើពិន្ទុចេញគ្រប់អស់ហើយ ទើបបើកឱ្យចុចប៊ូតុងវាយតម្លៃបាន
                            $disableEvaluationButton = false;
                        }
                    }

                    $hasYearSettings = ScoreGradeSetting::exists();
                    $resolverYearId = $hasYearSettings ? $academicYearId : null;

                    // Build a lookup map for curriculum subjects in this enrollment's curriculum
                    $csMap = [];
                    if ($selectedEnrollment->curriculum && $selectedEnrollment->curriculum->curriculumSubjects) {
                        foreach ($selectedEnrollment->curriculum->curriculumSubjects as $cs) {
                            $csMap[$cs->subject_id] = $cs;
                        }
                    }

                    $all_subjects = $selectedEnrollment->curriculum->subjects->map(function ($sub) use ($scores, $scoresGrouped, $csMap, $resolverYearId, $hideScores) {
                        $scoreValue = isset($scores[$sub->id]) ? (float) $scores[$sub->id] : null;
                        $hasScore = isset($scores[$sub->id]);

                        $subjectScores = $scoresGrouped->get($sub->id, collect());
                        $cs = $csMap[$sub->id] ?? null;
                        $teacher = $subjectScores->first()?->teacher ?? $cs?->teacher ?? null;
                        $teacherName = $teacher && $teacher->userInformation
                            ? $teacher->userInformation->full_name
                            : null;
                        $lastInput = $subjectScores->max('updated_at');
                        $lastInputDate = $lastInput ? $lastInput->format('d/m/Y H:i') : null;

                        if ($hideScores && $hasScore) {
                            return [
                                'id' => $sub->id,
                                'name' => $sub->name,
                                'score' => null,
                                'has_score' => true,
                                'grade' => null,
                                'grade_description' => null,
                                'min_score' => null,
                                'max_score' => null,
                                'color' => 'default',
                                'teacher_name' => $teacherName,
                                'last_input_date' => $lastInputDate,
                            ];
                        }

                        $gradeInfo = ($scoreValue !== null && $resolverYearId !== null) ? ScoreGradeSetting::resolveGrade($scoreValue, (int) $resolverYearId) : null;

                        return [
                            'id' => $sub->id,
                            'name' => $sub->name,
                            'score' => $scoreValue,
                            'has_score' => $hasScore,
                            'grade' => $gradeInfo ? $gradeInfo->grade : null,
                            'grade_description' => $gradeInfo ? $gradeInfo->description : null,
                            'min_score' => $gradeInfo ? (float) $gradeInfo->min_score : null,
                            'max_score' => $gradeInfo ? (float) $gradeInfo->max_score : null,
                            'color' => $gradeInfo ? ($gradeInfo->is_passing ? 'success' : 'error') : 'default',
                            'teacher_name' => $teacherName,
                            'last_input_date' => $lastInputDate,
                        ];
                    });

                    // Ranking
                    $rankingData = null;
                    if (! $hideScores) {
                        $curriculumId = $selectedEnrollment->curriculum_id;
                        $rankings = \App\Models\Educational\Student\StudentEnrollment::where('curriculum_id', $curriculumId)
                            ->leftJoin('scores', 'student_enrollments.id', '=', 'scores.student_enrollment_id')
                            ->select('student_enrollments.student_id', DB::raw('IFNULL(SUM(scores.score), 0) as total_score'))
                            ->groupBy('student_enrollments.student_id')
                            ->orderByDesc('total_score')
                            ->get();

                        $totalStudents = $rankings->count();
                        $studentRank = $rankings->search(fn ($i) => (int) $i->student_id === (int) $student->id);

                        $subjectsWithScores = $all_subjects->filter(fn ($s) => $s['score'] !== null);
                        $scoreValues = $subjectsWithScores->pluck('score')->map(fn ($s) => (float) $s);
                        $averageScore = $scoreValues->count() > 0 ? $scoreValues->average() : 0.0;
                        $overallGradeInfo = ($averageScore > 0 && $resolverYearId !== null) ? ScoreGradeSetting::resolveGrade($averageScore, (int) $resolverYearId) : null;

                        $rankingData = [
                            'rank' => $studentRank !== false ? $studentRank + 1 : null,
                            'total' => $totalStudents,
                            'total_score' => (float) $scores->sum(),
                            'average_score' => round($averageScore, 2),
                            'grade' => $overallGradeInfo ? $overallGradeInfo->grade : null,
                            'grade_description' => $overallGradeInfo ? $overallGradeInfo->description : null,
                        ];
                    }

                    $enrollmentsData[] = [
                        'enrollment' => $selectedEnrollment,
                        'all_subjects' => $all_subjects,
                        'ranking' => $rankingData,
                        'needs_evaluation' => $needsEvaluation,
                        'show_evaluation_button' => $showEvaluationButton,
                        'disable_evaluation_button' => $disableEvaluationButton,
                        'no_evaluation_form' => $noEvaluationForm,
                        'evaluation_slug' => $evaluationSlug,
                        'hide_scores' => $hideScores,
                        'scores_received' => (int) $subjectsWithScoresCount,
                        'scores_total' => (int) $totalSubjects,
                    ];
                }

                return [
                    'student' => $student,
                    'enrollmentsData' => $enrollmentsData,
                ];
            });
        };

        return Inertia::render('students/DashboardStudent', [
            'data' => Inertia::defer($getDeferredData),
            'options' => $options,
            'filters' => $filters,
        ]);
    }
}
