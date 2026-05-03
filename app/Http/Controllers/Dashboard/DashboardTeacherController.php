<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Educational\Timetable\Timetable;
use App\Models\Educational\Calendar\AcademicYear;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DashboardTeacherController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->teacher) {
            abort(403, 'Teacher record not found');
        }

        $academicYearId = $request->input('academic_year_id');
        $semesterId = $request->input('semester_id');

        // Current Academic Year Selection logic
        if (!$academicYearId) {
            $currentAY = AcademicYear::where('start_date', '<=', now())
                ->where('end_date', '>=', now())
                ->first();
            
            if (!$currentAY) {
                $currentAY = AcademicYear::orderByDesc('id')->first();
            }
            $academicYearId = $currentAY ? $currentAY->id : null;
        }

        $selectedAY = AcademicYear::with(['semesters' => function($q) {
            $q->orderBy('id');
        }])->find($academicYearId);

        if (!$semesterId && $selectedAY && $selectedAY->semesters->isNotEmpty()) {
            $semesterId = $selectedAY->semesters->first()->id;
        }

        $selectedSemester = \App\Models\Educational\Calendar\Semester::find($semesterId);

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

        return Inertia::render('teachers/DashboardTeacher', [
            'data' => [
                'teacher' => $teacher,
                'schedules' => $schedules,
                'announcements' => $announcements,
                'teachingStats' => $teachingStats,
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
                'academicYears' => AcademicYear::orderByDesc('id')->get(['id', 'name']),
                'semesters' => $selectedAY ? $selectedAY->semesters()->orderBy('id')->get(['id', 'name']) : []
            ],
            'filters' => [
                'academic_year_id' => (int)$academicYearId,
                'semester_id' => (int)$semesterId,
            ]
        ]);
    }
}
