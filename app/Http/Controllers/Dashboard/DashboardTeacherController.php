<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Traits\HasAcademicPeriodFilters;

class DashboardTeacherController extends Controller implements HasMiddleware
{
    use HasAcademicPeriodFilters;
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            new Middleware('role:Teacher'),
        ];
    }
    public function index(\Illuminate\Http\Request $request)
    {
        $request = $this->setDefaultAcademicPeriodFilters($request);
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->teacher) {
            abort(403, 'Teacher record not found');
        }

        $academicYearId = $request->input('academic_year_id');
        $semesterId = $request->input('semester_id');

        $allAYs = AcademicYear::getCachedList();
        $allSemesters = \App\Models\Educational\Calendar\Semester::getCachedList();

        // Current Academic Year Selection logic
        if (!$academicYearId) {
            $currentAY = $allAYs->first(function($ay) {
                return $ay->start_date <= now() && $ay->end_date >= now();
            }) ?? $allAYs->sortByDesc('id')->first();
            
            $academicYearId = $currentAY ? $currentAY->id : null;
        }

        $selectedAY = $allAYs->firstWhere('id', $academicYearId);
        $aySemesters = $academicYearId ? $allSemesters->where('academic_year_id', $academicYearId)->sortBy('id')->values() : collect();

        if (!$semesterId && $aySemesters->isNotEmpty()) {
            $semesterId = $aySemesters->first()->id;
        }

        $selectedSemester = $allSemesters->firstWhere('id', $semesterId);

        // Get teacher basic info
        $teacher = $user->teacher()->with(['userInformation:id,first_name,last_name,gender,avatar,user_id', 'department'])->first();

        // Check if teacher is management
        $isManagement = $teacher->position && $teacher->position->value !== 'teacher';
        $managementEvaluationForm = null;
        $needsEvaluation = false;

        if ($isManagement) {
            $facultyId = $user->faculty_id ?? ($teacher->department->faculty_id ?? null);

            if ($facultyId) {
                // Find active management form for this academic year & semester
                $managementEvaluationForm = \App\Models\Educational\Evaluation\EvaluationForm::where('academic_year_id', $academicYearId)
                    ->where('semester_id', $semesterId)
                    ->where('evaluator_type', 'management')
                    ->whereHas('teachers.department', function ($query) use ($facultyId) {
                        $query->where('faculty_id', $facultyId);
                    })
                    ->first();

                if ($managementEvaluationForm) {
                    // Check if current user has completed it
                    // The management form requires evaluating all assigned teachers
                    $teachersInFaculty = \App\Models\Educational\Teacher\Teacher::whereHas('department', function ($query) use ($facultyId) {
                            $query->where('faculty_id', $facultyId);
                        })
                        ->where('id', '!=', $teacher->id) // Cannot evaluate self
                        ->pluck('id')->toArray();

                    if (!empty($teachersInFaculty)) {
                        $needsEvaluation = !$managementEvaluationForm->isCompletedByManagement($user->id, $teachersInFaculty);
                    }
                }
            }
        }

        // Teaching Statistics (Current Month)
        $teachingStats = [
            'sessions' => 0,
            'hours' => 0,
            'absences' => 0,
        ];

        // Evaluation Statistics (Performance Analytics)
        $evaluationsQuery = \App\Models\Educational\Evaluation\Evaluation::where('teacher_id', $teacher->id)
            ->join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id');

        // Current Selected Average
        $currentEvaluationAvg = (clone $evaluationsQuery)
            ->where('evaluation_forms.academic_year_id', $academicYearId)
            ->where('evaluation_forms.semester_id', $semesterId)
            ->avg('evaluation_scores.score');

        // History breakdown
        $evaluationHistory = $evaluationsQuery
            ->select(
                'evaluation_forms.academic_year_id',
                'evaluation_forms.semester_id',
                \DB::raw('AVG(evaluation_scores.score) as avg_score'),
                \DB::raw('COUNT(DISTINCT evaluations.id) as response_count')
            )
            ->groupBy('evaluation_forms.academic_year_id', 'evaluation_forms.semester_id')
            ->get()
            ->map(function($item) use ($allAYs, $allSemesters) {
                $ay = $allAYs->firstWhere('id', $item->academic_year_id);
                $sem = $allSemesters->firstWhere('id', $item->semester_id);
                return [
                    'academic_year' => $ay ? $ay->name : 'N/A',
                    'semester' => $sem ? $sem->name : 'N/A',
                    'avg_score' => round($item->avg_score, 2),
                    'responses' => $item->response_count
                ];
            });

        return Inertia::render('teachers/DashboardTeacher', [
            'data' => [
                'teacher' => $teacher,
                'teachingStats' => $teachingStats,
                'evaluationStats' => [
                    'current_avg' => round($currentEvaluationAvg ?? 0, 2),
                    'history' => $evaluationHistory
                ],
                'currentAcademicYear' => $selectedAY ? [
                    'id' => $selectedAY->id,
                    'name' => $selectedAY->name,
                    'semester' => $selectedSemester ? [
                        'id' => $selectedSemester->id,
                        'name' => $selectedSemester->name,
                    ] : null,
                ] : null,
                'isManagement' => $isManagement,
                'managementEvaluationForm' => $managementEvaluationForm,
                'needsEvaluation' => $needsEvaluation,
            ],
            'options' => [
                'academicYears' => $allAYs->map(fn($ay) => ['id' => $ay->id, 'name' => $ay->name])->values(),
                'semesters' => $aySemesters->map(fn($s) => ['id' => $s->id, 'name' => $s->name])->values()
            ],
            'filters' => [
                'academic_year_id' => (int)$academicYearId,
                'semester_id' => (int)$semesterId,
            ]
        ]);
    }

    public function myEvaluation(\Illuminate\Http\Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || !$user->teacher) abort(403);
        $teacher = $user->teacher;

        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;

        // We reuse the logic from TeacherAnalysisReportController
        $analysisController = app(\App\Http\Controllers\Educational\Evaluation\Reports\TeacherAnalysisReportController::class);
        $data = $analysisController->getTeacherData($request, $teacher, true);

        // 2. Ranking Calculation per Semester
        $allHistoricalStats = DB::table('evaluation_scores')
            ->join('evaluations', 'evaluation_scores.evaluation_id', '=', 'evaluations.id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->select(
                'evaluation_forms.academic_year_id',
                'evaluation_forms.semester_id',
                'evaluations.teacher_id',
                DB::raw('AVG(evaluation_scores.score) as avg_score')
            )
            ->groupBy('evaluation_forms.academic_year_id', 'evaluation_forms.semester_id', 'evaluations.teacher_id')
            ->get();

        $historyWithRanking = $allHistoricalStats->groupBy(function($item) {
            return $item->academic_year_id . '-' . $item->semester_id;
        })->map(function($group) use ($teacher) {
            $sorted = $group->sortByDesc('avg_score')->values();
            $myRecord = $sorted->firstWhere('teacher_id', $teacher->id);
            if (!$myRecord) return null;
            
            $rank = $sorted->search(function($item) use ($teacher) {
                return $item->teacher_id === $teacher->id;
            }) + 1;

            $ay = AcademicYear::getCachedList()->firstWhere('id', $myRecord->academic_year_id);
            $sem = \App\Models\Educational\Calendar\Semester::getCachedList()->firstWhere('id', $myRecord->semester_id);

            return [
                'academic_year' => $ay ? $ay->name : 'N/A',
                'semester' => $sem ? $sem->name : 'N/A',
                'avg_score' => round($myRecord->avg_score, 2),
                'rank' => $rank,
                'total_teachers' => $group->count(),
                'academic_year_id' => $myRecord->academic_year_id,
                'semester_id' => $myRecord->semester_id
            ];
        })->filter()->values();

        $data['historyWithRanking'] = $historyWithRanking;

        return Inertia::render('teachers/EvaluationDetail', $data);
    }
}
