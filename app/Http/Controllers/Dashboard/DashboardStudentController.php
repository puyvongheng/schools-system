<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Educational\Timetable\Timetable;
use App\Models\Educational\Score\Score;
use App\Models\Educational\Score\ScoreGradeSetting;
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
// ទាញយក Enrollment + Related Info
$latestEnrollment = $student->latestEnrollment()
    ->with([
        'curriculum.majorDegreeLevel.major:id,name,department_id', // ត្រូវថែម department_id ដើម្បីឱ្យវាស្គាល់ផ្លូវទៅបន្ត
        'curriculum.majorDegreeLevel.degreeLevel:id,name',
        
        // កែត្រង់នេះ៖ ទាញ Faculty តាមរយៈ Department
        'curriculum.majorDegreeLevel.major.department.faculty:id,name', 
        
        'curriculum.studyShift:id,name',
        'curriculum.academicYear:id,name',
        'curriculum.generation:id,generations as name',
        'curriculum.subjects:id,name',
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


        // Scores from all student enrollments
        $scores = $student->scores()
            ->select('subject_id', DB::raw('SUM(score) as total_score'))
            ->groupBy('subject_id')
            ->pluck('total_score', 'subject_id');
        // Resolve Subject Grades
        $academicYearId = $latestEnrollment->curriculum->academic_year_id;
        
        // Check if grade settings exist for this year, otherwise find the latest available year
        $hasYearSettings = ScoreGradeSetting::where('academic_year_id', $academicYearId)->exists();
        $resolverYearId = $hasYearSettings ? $academicYearId : ScoreGradeSetting::max('academic_year_id');

        $all_subjects = $latestEnrollment->curriculum->subjects->map(function($sub) use ($scores, $resolverYearId) {
            $scoreValue = isset($scores[$sub->id]) ? (float)$scores[$sub->id] : null;
            $gradeInfo = $scoreValue !== null ? ScoreGradeSetting::resolveGrade($scoreValue, $resolverYearId) : null;
            
            return [
                'id'                => $sub->id,
                'name'              => $sub->name,
                'score'             => $scoreValue,
                'grade'             => $gradeInfo ? $gradeInfo->grade : null,
                'grade_description' => $gradeInfo ? $gradeInfo->description : null,
                'min_score'         => $gradeInfo ? (float)$gradeInfo->min_score : null,
                'max_score'         => $gradeInfo ? (float)$gradeInfo->max_score : null,
                'color'             => $gradeInfo ? ($gradeInfo->is_passing ? 'success' : 'error') : 'default'
            ];
        });

        // Calculate Ranking in the same Curriculum
        $curriculumId = $latestEnrollment->curriculum_id;
        
        $rankings = \App\Models\Educational\StudentEnrollment::where('curriculum_id', $curriculumId)
            ->leftJoin('scores', 'student_enrollments.id', '=', 'scores.student_enrollment_id')
            ->select('student_enrollments.student_id', DB::raw('IFNULL(SUM(scores.score), 0) as total_score'))
            ->groupBy('student_enrollments.student_id')
            ->orderByDesc('total_score')
            ->get();

        $totalStudents = $rankings->count();
        $studentRank = $rankings->search(function ($item) use ($student) {
            return (int)$item->student_id === (int)$student->id;
        });

        // Resolve Grade for Average Score
        $subjectsWithScores = $all_subjects->filter(fn($s) => $s['score'] !== null);
        $scoreValues = $subjectsWithScores->pluck('score')->map(fn($s) => (float)$s);
        $averageScore = $scoreValues->count() > 0 ? $scoreValues->average() : 0.0;
        $overallGradeInfo = $averageScore > 0 ? ScoreGradeSetting::resolveGrade($averageScore, $resolverYearId) : null;

        $rankingData = [
            'rank'              => $studentRank !== false ? $studentRank + 1 : null,
            'total'             => $totalStudents,
            'total_score'       => (float)$scores->sum(),
            'average_score'     => round($averageScore, 2),
            'grade'             => $overallGradeInfo ? $overallGradeInfo->grade : null,
            'grade_description' => $overallGradeInfo ? $overallGradeInfo->description : null,
            'min_score'         => $overallGradeInfo ? $overallGradeInfo->min_score : null,
            'max_score'         => $overallGradeInfo ? $overallGradeInfo->max_score : null,
        ];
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
                'semesters'        => $semesters,
                'ranking'          => $rankingData
            ]
        ]);
    }
}
