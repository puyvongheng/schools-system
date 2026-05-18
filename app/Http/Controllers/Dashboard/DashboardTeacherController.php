<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Educational\Timetable\Timetable;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class DashboardTeacherController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            new Middleware('role:Teacher'),
        ];
    }
    public function index(\Illuminate\Http\Request $request)
    {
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
        $teacher = $user->teacher()->with(['userInformation:id,first_name,last_name,gender,avatar,user_id'])->first();

        // Get schedules for this teacher filtered by AY and Semester
        $schedulesQuery = Timetable::with([
            'subject:id,name',
            'room:id,name',
            'timeSlot' => function ($q) {
                $q->select('id', 'session_day', 'session_time_start', 'session_time_end', 'shift_id')
                    ->with('shift:id,name');
            },
            'majorDegreeLevel.major:id,name',
            'majorDegreeLevel.degreeLevel:id,name',
            'academicYear:id,name',
            'semester:id,name',
        ])
        ->where('teacher_id', $teacher->id);

        if ($academicYearId) $schedulesQuery->where('academic_year_id', $academicYearId);
        if ($semesterId) $schedulesQuery->where('semester_id', $semesterId);

        $schedules = $schedulesQuery->get()
            ->map(function ($item) {
                if (!$item->shift_id && $item->timeSlot) {
                    $item->shift_id = $item->timeSlot->shift_id;
                }
                return $item;
            });

        // Get active announcements
        $announcements = \App\Models\Educational\Announcement\Announcement::where('is_active', true)
            ->select('id', 'title', 'content', 'type', 'publish_date', 'image')
            ->orderByDesc('publish_date')
            ->take(5)
            ->get();

        // Teaching Statistics (Current Month)
        $teachingStats = [
            'sessions' => $teacher->attendances()->whereYear('attendance_date', now()->year)->whereMonth('attendance_date', now()->month)->count(),
            'hours' => round($teacher->attendances()->whereYear('attendance_date', now()->year)->whereMonth('attendance_date', now()->month)->sum('duration_minutes') / 60, 1),
            'absences' => $teacher->attendances()->whereYear('attendance_date', now()->year)->whereMonth('attendance_date', now()->month)->where('status', 'absent')->count(),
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
                'schedules' => $schedules,
                'announcements' => $announcements,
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

        // 1. Get Criteria Breakdown for selected period
        $criteriaStats = DB::table('evaluation_scores')
            ->join('evaluations', 'evaluation_scores.evaluation_id', '=', 'evaluations.id')
            ->join('evaluation_criteria', 'evaluation_scores.criteria_id', '=', 'evaluation_criteria.id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->where('evaluations.teacher_id', $teacher->id)
            ->select(
                'evaluation_criteria.id',
                'evaluation_criteria.question',
                'evaluation_criteria.code',
                DB::raw('AVG(evaluation_scores.score) as avg_score'),
                DB::raw('COUNT(evaluation_scores.id) as response_count')
            );
        
        if ($academicYearId) $criteriaStats->where('evaluation_forms.academic_year_id', $academicYearId);
        if ($semesterId) $criteriaStats->where('evaluation_forms.semester_id', $semesterId);

        $criteriaBreakdown = $criteriaStats->groupBy('evaluation_criteria.id', 'evaluation_criteria.question', 'evaluation_criteria.code')
            ->orderBy('avg_score', 'desc')
            ->get();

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

        return Inertia::render('teachers/EvaluationDetail', [
            'teacher' => $teacher->load('userInformation'),
            'criteriaBreakdown' => $criteriaBreakdown,
            'historyWithRanking' => $historyWithRanking,
            'filters' => [
                'academic_year_id' => (int)$academicYearId,
                'semester_id' => (int)$semesterId,
            ],
            'options' => [
                'academicYears' => AcademicYear::getCachedList()->map(fn($ay) => ['id' => $ay->id, 'name' => $ay->name])->values(),
                'semesters' => \App\Models\Educational\Calendar\Semester::getCachedList()->map(fn($s) => ['id' => $s->id, 'name' => $s->name, 'academic_year_id' => $s->academic_year_id])->values()
            ]
        ]);
    }
}
