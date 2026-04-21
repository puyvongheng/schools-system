<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use App\Models\Educational\Timetable\{Timetable, TimeSlot};
use Illuminate\Http\Request;
use Inertia\Inertia;

class StudentTimetableController extends Controller
{
    public function myTimetables(Request $request)
    {
        $user = auth()->user();
        if (!$user->student) {
            return redirect()->back()->with('error', 'Only students can access their timetable.');
        }

        $student = $user->student;
        // Fetch latest active enrollment
        $enrollment = $student->enrollments()
            ->with(['curriculum.majorDegreeLevel.major', 'curriculum.academicYear', 'curriculum.semester', 'curriculum.studyShift'])
            ->latest()
            ->first();

        if (!$enrollment || !$enrollment->curriculum) {
            return Inertia::render('Educational/Student/forstudnet/MyTimetable', [
                'grouped' => [],
                'timeSlots' => [],
                'student' => $student,
                'message' => 'No active enrollment found.'
            ]);
        }

        $curriculum = $enrollment->curriculum;
        
        // Define filters based on student's enrollment
        $filters = [
            'major_degree_level_id' => $curriculum->major_degree_level_id,
            'academic_year_id'      => $curriculum->academic_year_id,
            'semester_id'           => $curriculum->semester_id,
            'shift_id'              => $curriculum->shift_id,
            'year_level'            => $curriculum->year_level,
            'generation_id'         => $curriculum->generation_id,
        ];

        // Fetch time slots for the student's shift
        $timeSlots = TimeSlot::orderBy('session_time_start')
            ->where('shift_id', $curriculum->shift_id)
            ->get()
            ->map(fn ($ts) => [
                'id'                 => $ts->id,
                'session_day'       => trim($ts->session_day),
                'session_time_start'=> substr($ts->session_time_start, 0, 5),
                'session_time_end'  => substr($ts->session_time_end, 0, 5),
                'label'             => trim($ts->label),
            ]);

        // Fetch the actual timetable records
        $timetables = Timetable::where($filters)
            ->with(['teacher.userInformation', 'room:id,name', 'subject:id,name', 'timeSlot'])
            ->get();

        // Grouping logic for the grid
        $grouped = [];
        foreach ($timeSlots as $ts) {
            $timeKey = $ts['session_time_start'] . ' - ' . $ts['session_time_end'];
            if (!isset($grouped[$timeKey])) {
                $grouped[$timeKey] = ['time' => $timeKey, 'days' => []];
            }
            
            $dayKey = trim($ts['session_day']);
            $matched = $timetables->first(fn($t) => $t->time_slots_id == $ts['id']);
            
            $grouped[$timeKey]['days'][$dayKey] = $matched ? [
                'subject' => $matched->subject->name ?? '-',
                'teacher' => ($matched->teacher->userInformation->last_name ?? '') . ' ' . ($matched->teacher->userInformation->first_name ?? ''),
                'room'    => $matched->room->name ?? '-',
                'academic_year' => $curriculum->academicYear->name ?? '',
                'semester'      => $curriculum->semester->name ?? '',
            ] : null;
        }

        return Inertia::render('Educational/Student/forstudnet/MyTimetable', [
            'grouped'    => $grouped,
            'timeSlots'  => $timeSlots,
            'enrollment' => $enrollment,
            'currentAY'  => $curriculum->academicYear,
            'student'    => [
                'id'   => $student->id,
                'code' => $student->code,
                'name' => ($student->userInformation->latin_last_name ?? '') . ' ' . ($student->userInformation->latin_first_name ?? '')
            ]
        ]);
    }
}
