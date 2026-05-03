<?php

namespace App\Http\Controllers\Educational\Student\Portal;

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
            return Inertia::render('students/MyTimetable', [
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
            'academic_year_id' => $curriculum->academic_year_id,
            'semester_id' => $curriculum->semester_id,
            'shift_id' => $curriculum->shift_id,
            'year_level' => $curriculum->year_level,
            'generation_id' => $curriculum->generation_id,
        ];

        // Fetch time slots for the student's shift
        $timeSlots = TimeSlot::orderBy('session_time_start')
            ->where('shift_id', $curriculum->shift_id)
            ->get()
            ->map(fn($ts) => [
                'id' => $ts->id,
                'session_day' => trim($ts->session_day),
                'session_time_start' => substr($ts->session_time_start, 0, 5),
                'session_time_end' => substr($ts->session_time_end, 0, 5),
                'label' => trim($ts->label),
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
                'room' => $matched->room->name ?? '-',
                'academic_year' => $curriculum->academicYear->name ?? '',
                'semester' => $curriculum->semester->name ?? '',
            ] : null;
        }

        return Inertia::render('students/MyTimetable', [
            'grouped' => $grouped,
            'timeSlots' => $timeSlots,
            'student' => $student,
            'enrollment' => $enrollment,
            'currentAY' => $enrollment->curriculum->academicYear ?? null,
            'message' => count($grouped) > 0 ? '' : 'No timetable found for your current enrollment.'
        ]);
    }

    // ✅ API Endpoint for Mobile App
    public function apiMyTimetables(Request $request)
    {
        $user = auth()->user();
        $student = $user->student;
        if (!$student) {
            return response()->json([
                'error' => 'Student record not found',
                'message' => 'The authenticated user ('.$user->email.') is not associated with any student record in the database.'
            ], 403);
        }

        $enrollment = $student->enrollments()->latest()->first();
        if (!$enrollment || !$enrollment->curriculum) {
            return response()->json([]);
        }

        $curriculum = $enrollment->curriculum;
        $filters = [
            'major_degree_level_id' => $curriculum->major_degree_level_id,
            'academic_year_id' => $curriculum->academic_year_id,
            'semester_id' => $curriculum->semester_id,
            'shift_id' => $curriculum->shift_id,
            'year_level' => $curriculum->year_level,
            'generation_id' => $curriculum->generation_id,
        ];

        $timetables = Timetable::where($filters)
            ->with(['teacher.userInformation', 'room:id,name', 'subject:id,name', 'timeSlot'])
            ->get()
            ->map(function ($t) {
                return [
                    'id' => $t->id,
                    'subject' => [
                        'name' => $t->subject->name ?? 'Unknown',
                    ],
                    'teacher' => [
                        'full_name' => ($t->teacher->userInformation->last_name ?? '') . ' ' . ($t->teacher->userInformation->first_name ?? ''),
                    ],
                    'room' => [
                        'name' => $t->room->name ?? 'N/A',
                    ],
                    'time_slot' => [
                        'session_day' => $t->timeSlot->session_day ?? '?',
                        'session_time_start' => $t->timeSlot->session_time_start ? substr($t->timeSlot->session_time_start, 0, 5) : '',
                    ]
                ];
            });

        return response()->json($timetables);
    }

    public function apiDownloadPdf(Request $request)
    {
        // For API download, we allow token in query for browser access
        if ($request->has('token')) {
            $token = $request->token;
            // Handle Sanctum token format "id|plain_text_token"
            if (str_contains($token, '|')) {
                $token = explode('|', $token)[1];
            }
            
            $user = \App\Models\User::whereHas('tokens', function($q) use ($token) {
                $q->where('token', hash('sha256', $token));
            })->first();
            
            if ($user) {
                auth()->login($user);
            } else {
                return response()->json(['error' => 'Invalid token'], 401);
            }
        }

        $user = auth()->user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);
        
        $student = $user->student;
        if (!$student) {
            return response()->json([
                'error' => 'Forbidden: User is not a student',
                'message' => 'You must be registered as a student to access the timetable.'
            ], 403);
        }

        $enrollment = $student->enrollments()->latest()->first();
        if (!$enrollment) return response()->json(['error' => 'No enrollment'], 404);

        $curriculum = $enrollment->curriculum;
        
        // Use the same logic as the main TimetableController but with student's curriculum
        $timetableController = app(\App\Http\Controllers\Educational\timetable\TimetableController::class);
        
        $request->merge([
            'major_degree_level_id' => $curriculum->major_degree_level_id,
            'academic_years_id' => $curriculum->academic_year_id,
            'semester_id' => $curriculum->semester_id,
            'shift_id' => $curriculum->shift_id,
            'year_level' => $curriculum->year_level,
            'generation_id' => $curriculum->generation_id,
        ]);

        return $timetableController->pdf($request);
    }
}
