<?php

namespace App\Http\Controllers\Educational\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Educational\Timetable\{Timetable, TimeSlot};
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class TeacherTimetableController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
        ];
    }
    public function myTimetables(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->teacher) {
            return redirect()->back()->with('error', 'Only teachers can access this page.');
        }

        $teacher = $user->teacher;
        
        // Filter inputs
        $academicYearId = $request->input('academic_year_id');
        $semesterId = $request->input('semester_id');

        // Fetch all timetable entries for this teacher with filters
        $query = Timetable::where('teacher_id', $teacher->id)
            ->with(['room:id,name', 'subject:id,name', 'timeSlot', 'majorDegreeLevel.major', 'semester', 'shift', 'academicYear']);

        if ($academicYearId) {
            $query->where('academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $query->where('semester_id', $semesterId);
        }

        $timetables = $query->get();

        // Get unique time slots to build the grid rows based on filtered timetables
        $timeSlotIds = $timetables->pluck('time_slots_id')->unique();
        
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

        // Fetch all academic years with their semesters for dependent filters
        $academicYears = \App\Models\Educational\Calendar\AcademicYear::with('semesters')
            ->orderBy('name', 'desc')
            ->get();
        $semesters = \App\Models\Educational\Calendar\Semester::orderBy('name', 'asc')->get();

        return Inertia::render('teachers/MyTimetable', [
            'grouped'        => $grouped,
            'academicYears' => $academicYears,
            'semesters'      => $semesters,
            'filters'        => [
                'academic_year_id' => $academicYearId ? (int)$academicYearId : null,
                'semester_id'      => $semesterId ? (int)$semesterId : null,
            ],
            'teacher'   => [
                'id'   => $teacher->id,
                'code' => $teacher->code,
                'name' => ($teacher->userInformation->last_name ?? '') . ' ' . ($teacher->userInformation->first_name ?? '')
            ]
        ]);
    }
}
