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

        $student = $user->student;

        // Load basic relations
        $student->load([
            'userInformation:id,first_name,last_name,gender,user_id',
            'latestEnrollment.major:id,name',
            'latestEnrollment.academicYear:id,name',
            'latestEnrollment.payments'
        ]);



        $latestEnrollment = $student->latestEnrollment;

        $academicYear = $latestEnrollment?->academicYear;
        $semesters = $academicYear?->lastSemester;

        $timetables   = collect();
        $all_subjects = collect();

        if ($latestEnrollment) {

            /* ================= TIMETABLE ================= */
            $timetables = Timetable::with([
                'subject:id,name',
                'teacher.userInformation:id,first_name,last_name',
                'room:id,name',
                'timeSlot',
            ])
                ->where('major_degree_level_id', $latestEnrollment->major_degree_level_id)
                ->where('academic_year_id', $latestEnrollment->academic_year_id)
                ->where('year_level', $latestEnrollment->year_level)
                ->where('generation_id', $latestEnrollment->generation_id)
                ->where('shift_id', $latestEnrollment->shift_id)
                ->where('semester_id', $semesters->id)
                ->orderBy('time_slots_id')
                ->get();

            /* ================= STUDENT SCORES ================= */
            $scores = Score::where('student_enrollment_id', $latestEnrollment->id)
                ->select(
                    'subject_id',
                    DB::raw('SUM(score) as total_score')
                )
                ->groupBy('subject_id')
                ->get()
                ->keyBy('subject_id');


            /* ================= SUBJECT LIST + SCORE ================= */
            $all_subjects = $timetables
                ->pluck('subject')
                ->filter()
                ->unique('id')
                ->map(function ($subject) use ($scores) {
                    return [
                        'id'    => $subject->id,
                        'name'  => $subject->name,
                        'score' => $scores[$subject->id]->total_score ?? null,
                    ];
                })
                ->values();
        }
        $announcements = \App\Models\Educational\Announcement::where('is_active', true)
            ->orderByDesc('publish_date')
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        return Inertia::render('Dashboard/DashboardStudent', [
            'student'          => $student,
            'latestEnrollment' => $latestEnrollment,
            'timetables'       => $timetables,
            'all_subjects'     => $all_subjects,
            'announcements'    => $announcements,
            'semesters' => $semesters

        ]);
    }
}
