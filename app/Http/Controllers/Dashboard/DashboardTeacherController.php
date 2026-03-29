<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Educational\Timetable\Timetable;
use App\Models\Educational\AcademicYear;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DashboardTeacherController extends Controller
{
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->teacher) {
            abort(403, 'Teacher record not found');
        }

        // Get teacher basic info
        $teacher = $user->teacher()->with(['userInformation:id,first_name,last_name,gender,avatar,user_id'])->first();

        // Get schedules for this teacher
        $schedules = Timetable::with([
            'subject:id,name',
            'room:id,name',
            'timeSlot' => function($q) {
                $q->select('id', 'session_day', 'session_time_start', 'session_time_end', 'shift_id')
                  ->with('shift:id,name');
            },
            'majorDegreeLevel.major:id,name',
            'majorDegreeLevel.degreeLevel:id,name',
            'academicYear:id,name',
            'semester:id,name',
        ])
        ->where('teacher_id', $teacher->id)
        ->get()
        ->map(function ($item) {
            // Backfill shift_id from timeSlot if not stored directly on timetable row
            if (!$item->shift_id && $item->timeSlot) {
                $item->shift_id = $item->timeSlot->shift_id;
            }
            return $item;
        });

        // Current Academic Year & Semester
        $currentAcademicYear = AcademicYear::with('lastSemester')
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->first();

        // Fallback: latest academic year if no current match
        if (!$currentAcademicYear) {
            $currentAcademicYear = AcademicYear::with('lastSemester')
                ->orderByDesc('id')
                ->first();
        }

        // Get active announcements
        $announcements = \App\Models\Educational\Announcement::where('is_active', true)
            ->select('id', 'title', 'content', 'type', 'publish_date', 'image')
            ->orderByDesc('publish_date')
            ->take(5)
            ->get();

        return Inertia::render('Dashboard/DashboardTeacher', [
            'data' => [
                'teacher'              => $teacher,
                'schedules'            => $schedules,
                'announcements'        => $announcements,
                'currentAcademicYear'  => $currentAcademicYear ? [
                    'id'       => $currentAcademicYear->id,
                    'name'     => $currentAcademicYear->name,
                    'semester' => $currentAcademicYear->lastSemester ? [
                        'id'   => $currentAcademicYear->lastSemester->id,
                        'name' => $currentAcademicYear->lastSemester->name,
                    ] : null,
                ] : null,
            ]
        ]);
    }
}
