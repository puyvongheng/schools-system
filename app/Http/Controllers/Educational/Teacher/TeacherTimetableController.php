<?php

namespace App\Http\Controllers\Educational\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Educational\Timetable\{Timetable, TimeSlot};
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class TeacherTimetableController extends Controller
{
    public function myTimetables(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->teacher) {
            return redirect()->back()->with('error', 'Only teachers can access this page.');
        }

        $teacher = $user->teacher;
        
        // Fetch all timetable entries for this teacher
        $timetables = Timetable::where('teacher_id', $teacher->id)
            ->with(['room:id,name', 'subject:id,name', 'timeSlot', 'majorDegreeLevel.major', 'semester', 'shift', 'academicYear'])
            ->get();

        // Get unique time slots to build the grid rows
        $timeSlotIds = $timetables->pluck('time_slots_id')->unique();
        
        // We might want to show standard time slots, but here we only show where the teacher has classes
        $timeSlots = TimeSlot::whereIn('id', $timeSlotIds)
            ->orderBy('session_time_start')
            ->get()
            ->map(fn ($ts) => [
                'id'                 => $ts->id,
                'session_day'       => trim($ts->session_day),
                'session_time_start'=> substr($ts->session_time_start, 0, 5),
                'session_time_end'  => substr($ts->session_time_end, 0, 5),
            ]);

        $grouped = [];
        foreach ($timeSlots as $ts) {
            $timeKey = $ts['session_time_start'] . ' - ' . $ts['session_time_end'];
            if (!isset($grouped[$timeKey])) {
                $grouped[$timeKey] = ['time' => $timeKey, 'days' => []];
            }
            
            // Multiple classes at the same time (e.g. overlapping shifts) can be possible
            $matchedEntries = $timetables->where('time_slots_id', $ts['id']);
            
            foreach ($matchedEntries as $matched) {
                if (!isset($grouped[$timeKey]['days'][$ts['session_day']])) {
                    $grouped[$timeKey]['days'][$ts['session_day']] = [];
                }
                
                $grouped[$timeKey]['days'][$ts['session_day']][] = [
                    'subject'  => $matched->subject->name ?? '-',
                    'room'     => $matched->room->name ?? '-',
                    'class'    => ($matched->majorDegreeLevel->major->name ?? '') . ' (Y' . $matched->year_level . ')',
                    'semester' => $matched->semester->name ?? '',
                    'academic_year' => $matched->academicYear->name ?? '',
                    'shift'    => $matched->shift->name ?? '',
                ];
            }
        }

        // Current Academic context
        $currentAY = \App\Models\Educational\Calendar\AcademicYear::with('lastSemester')
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->first();

        return Inertia::render('Educational/Teacher/Timetable/MyTimetable', [
            'grouped'   => $grouped,
            'currentAY' => $currentAY,
            'teacher'   => [
                'id'   => $teacher->id,
                'code' => $teacher->code,
                'name' => ($teacher->userInformation->last_name ?? '') . ' ' . ($teacher->userInformation->first_name ?? '')
            ]
        ]);
    }
}
