<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Educational\Timetable;
use App\Models\Educational\Score\Score;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardStudentController extends Controller
{
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->student) {
            abort(403, 'Student record not found');
        }

        // ទាញយក Student + Info
        $student = $user->student()->with(['userInformation:id,first_name,last_name,gender,user_id'])->first();

        // ទាញយក Enrollment + Related Info
        $latestEnrollment = $student->latestEnrollment()
            ->with([
                'curriculum.majorDegreeLevel.major:id,name',
                'curriculum.studyShift:id,name',
                'curriculum.academicYear:id,name',
                'curriculum.generation:id,generations as name',
                'payments:id,student_enrollment_id'
            ])
            ->first();

        if (!$latestEnrollment) {
            return Inertia::render('Dashboard/DashboardStudent', ['data' => ['student' => $student]]);
        }

        $semesters = $latestEnrollment->curriculum->academicYear?->lastSemester;

        // Timetables
        $timetables = Timetable::with([
            'subject:id,name',
            'teacher.userInformation:id,first_name,last_name',
            'room:id,name',
            'timeSlot:id,session_day,session_time_start,session_time_end',
        ])
        
            ->where([
                ['major_degree_level_id', $latestEnrollment->curriculum->major_degree_level_id],
                ['academic_year_id', $latestEnrollment->curriculum->academic_year_id],
                ['year_level', $latestEnrollment->curriculum->year_level],
                ['generation_id', $latestEnrollment->curriculum->generation_id],
                ['shift_id', $latestEnrollment->curriculum->shift_id],
                ['semester_id', $semesters?->id],
            ])

            ->orderBy('time_slots_id')
            ->get();


        // Scores
        $scores = Score::where('student_enrollment_id', $latestEnrollment->id)
            ->select('subject_id', DB::raw('SUM(score) as total_score'))
            ->groupBy('subject_id')
            ->pluck('total_score', 'subject_id');


            
        // Subject List
        $all_subjects = $timetables->pluck('subject')
            ->filter()->unique('id')->values()
            ->map(fn($sub) => [
                'id'    => $sub->id,
                'name'  => $sub->name,
                'score' => $scores[$sub->id] ?? null
            ]);



            

        // Announcements
        $announcements = \App\Models\Educational\Announcement::where('is_active', true)
            ->select('id', 'title', 'content', 'type', 'publish_date', 'image')
            ->orderByDesc('publish_date')
            ->take(5)
            ->get();

        // ✅ ផ្ញើទៅតែ Key "data" មួយគត់
        return Inertia::render('Dashboard/DashboardStudent', [
            'data' => [
                'student'          => $student,
                'latestEnrollment' => $latestEnrollment,
                'timetables'       => $timetables->isEmpty() ? null : $timetables,
                'all_subjects'     => $all_subjects,
                'announcements'    => $announcements,
                'semesters'        => $semesters
            ]
        ]);
    }
}
