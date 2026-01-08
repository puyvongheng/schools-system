<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Educational\Timetable;
use Inertia\Inertia;
use Carbon\Carbon;


use App\Models\Educational\Student;
use App\Models\Educational\StudentEnrollment;
use App\Models\Educational\PublicRegister\Applicant;
use Illuminate\Support\Facades\Auth;

class DashboardStudentController extends Controller
{
    public function index()


    {


        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->student) {
            abort(403, 'Student record not found');
        }

        // 🛑 Safety check
        if (!$user || !$user->student) {
            abort(403, 'Student record not found');
        }
        $student = $user->student;

        $student->load([
            'userInformation:id,first_name,last_name,avatar,phone,dob,gender,user_id',
            'latestEnrollment.major:id,name',
            'latestEnrollment.academicYear:id,name',
        ]);


        $latestEnrollment = $student->latestEnrollment;

        $timetables = collect();
        $all_subjects = collect();



        if ($latestEnrollment) {


            $timetables = Timetable::with([
            'subject:id,name',
            'teacher.userInformation:id,first_name,last_name',
            'room:id,name',
            'timeSlot',
        ])
            ->where('major_id', $latestEnrollment->major_id)
            ->where('academic_year_id', $latestEnrollment->academic_year_id)
            // ->where('semester_id', $latestEnrollment->semester_id)
            ->where('year_level', $latestEnrollment->year_level)
            ->where('generation_id', $latestEnrollment->generation_id)
            ->orderBy('time_slots_id')
            ->get();


        $all_subjects = $timetables
            ->pluck('subject')
            ->filter()
            ->unique('id')
            ->map(fn($subject) => [
                'id'    => $subject->id,
                'name'  => $subject->name,
                'score' => null, // 👈 ពិន្ទុអាច null
            ])
            ->values();
        }



        // // បន្ទាប់មកបងអាចទាញយកតែឈ្មោះមុខវិជ្ជាមកបង្ហាញ
        // $subjects = $results->pluck('subject.name')->unique();
        /* =========================
         |  Inertia Render
         |=========================*/

        return Inertia::render('Dashboard/DashboardStudent', [
            // 'chart'              => $chart,
            'student'          => $student,
            'latestEnrollment' => $student->latestEnrollment,
            'timetables'       => $timetables,
            'all_subjects' => $all_subjects,


        ]);
    }
}
