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
    public function index(\Illuminate\Http\Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user || !$user->student) {
            abort(403, 'Student record not found');
        }

        $student = $user->student()->with(['userInformation:id,first_name,last_name,gender,user_id'])->first();

        // Get all academic periods this student has been enrolled in
        $enrollmentHistory = $student->enrollments()
            ->with(['curriculum.academicYear', 'curriculum.semester'])
            ->get()
            ->map(fn($e) => [
                'academic_year_id' => $e->curriculum->academic_year_id,
                'academic_year_name' => $e->curriculum->academicYear->name ?? 'N/A',
                'semester_id' => $e->curriculum->semester_id,
                'semester_name' => $e->curriculum->semester->name ?? 'N/A',
                'year_level' => $e->curriculum->year_level,
            ])
            ->unique(fn($i) => $i['academic_year_id'].$i['semester_id'].$i['year_level'])
            ->values();

        $filters = [
            'academic_year_id' => $request->input('academic_year_id'),
            'semester_id' => $request->input('semester_id'),
            'year_level' => $request->input('year_level'),
        ];

        // Find the matching enrollment
        $enrollmentQuery = $student->enrollments()
            ->with([
                'curriculum.majorDegreeLevel.major:id,name,department_id',
                'curriculum.majorDegreeLevel.degreeLevel:id,name',
                'curriculum.majorDegreeLevel.major.department.faculty:id,name',
                'curriculum.studyShift:id,name',
                'curriculum.academicYear:id,name',
                'curriculum.semester:id,name',
                'curriculum.generation:id,generations as name',
                'curriculum.subjects:id,name',
                'payments:id,student_enrollment_id'
            ]);

        if ($filters['academic_year_id'] && $filters['semester_id'] && $filters['year_level']) {
            $enrollmentQuery->whereHas('curriculum', function($q) use ($filters) {
                $q->where('academic_year_id', $filters['academic_year_id'])
                  ->where('semester_id', $filters['semester_id'])
                  ->where('year_level', $filters['year_level']);
            });
            $selectedEnrollment = $enrollmentQuery->first();
        } else {
            $selectedEnrollment = $student->latestEnrollment()
                ->with([
                    'curriculum.majorDegreeLevel.major:id,name,department_id',
                    'curriculum.majorDegreeLevel.degreeLevel:id,name',
                    'curriculum.majorDegreeLevel.major.department.faculty:id,name',
                    'curriculum.studyShift:id,name',
                    'curriculum.academicYear:id,name',
                    'curriculum.semester:id,name',
                    'curriculum.generation:id,generations as name',
                    'curriculum.subjects:id,name',
                    'payments:id,student_enrollment_id'
                ])
                ->first();
        }

        if (!$selectedEnrollment) {
            return Inertia::render('students/DashboardStudent', [
                'data' => ['student' => $student],
                'options' => ['history' => $enrollmentHistory],
                'filters' => $filters
            ]);
        }

        // Set current filters if they were empty
        if (!$filters['academic_year_id']) {
            $filters['academic_year_id'] = $selectedEnrollment->curriculum->academic_year_id;
            $filters['semester_id'] = $selectedEnrollment->curriculum->semester_id;
            $filters['year_level'] = $selectedEnrollment->curriculum->year_level;
        }

        // Timetables
        $timetables = Timetable::with([
            'subject:id,name',
            'teacher.userInformation:id,first_name,last_name',
            'room:id,name',
            'timeSlot:id,session_day,session_time_start,session_time_end',
        ])
        ->where([
            ['major_degree_level_id', $selectedEnrollment->curriculum->major_degree_level_id],
            ['academic_year_id', $selectedEnrollment->curriculum->academic_year_id],
            ['year_level', $selectedEnrollment->curriculum->year_level],
            ['generation_id', $selectedEnrollment->curriculum->generation_id],
            ['shift_id', $selectedEnrollment->curriculum->shift_id],
            ['semester_id', $selectedEnrollment->curriculum->semester_id],
        ])
        ->orderBy('time_slots_id')
        ->get();

        // Scores
        $scores = $student->scores()
            ->where('student_enrollment_id', $selectedEnrollment->id)
            ->select('subject_id', DB::raw('SUM(score) as total_score'))
            ->groupBy('subject_id')
            ->pluck('total_score', 'subject_id');

        $academicYearId = $selectedEnrollment->curriculum->academic_year_id;
        $hasYearSettings = ScoreGradeSetting::where('academic_year_id', $academicYearId)->exists();
        $resolverYearId = $hasYearSettings ? $academicYearId : ScoreGradeSetting::max('academic_year_id');

        $all_subjects = $selectedEnrollment->curriculum->subjects->map(function ($sub) use ($scores, $resolverYearId) {
            $scoreValue = isset($scores[$sub->id]) ? (float) $scores[$sub->id] : null;
            $gradeInfo = $scoreValue !== null ? ScoreGradeSetting::resolveGrade($scoreValue, $resolverYearId) : null;

            return [
                'id' => $sub->id,
                'name' => $sub->name,
                'score' => $scoreValue,
                'grade' => $gradeInfo ? $gradeInfo->grade : null,
                'grade_description' => $gradeInfo ? $gradeInfo->description : null,
                'min_score' => $gradeInfo ? (float) $gradeInfo->min_score : null,
                'max_score' => $gradeInfo ? (float) $gradeInfo->max_score : null,
                'color' => $gradeInfo ? ($gradeInfo->is_passing ? 'success' : 'error') : 'default'
            ];
        });

        // Ranking
        $curriculumId = $selectedEnrollment->curriculum_id;
        $rankings = \App\Models\Educational\Student\StudentEnrollment::where('curriculum_id', $curriculumId)
            ->leftJoin('scores', 'student_enrollments.id', '=', 'scores.student_enrollment_id')
            ->select('student_enrollments.student_id', DB::raw('IFNULL(SUM(scores.score), 0) as total_score'))
            ->groupBy('student_enrollments.student_id')
            ->orderByDesc('total_score')
            ->get();

        $totalStudents = $rankings->count();
        $studentRank = $rankings->search(fn($i) => (int)$i->student_id === (int)$student->id);

        $subjectsWithScores = $all_subjects->filter(fn($s) => $s['score'] !== null);
        $scoreValues = $subjectsWithScores->pluck('score')->map(fn($s) => (float)$s);
        $averageScore = $scoreValues->count() > 0 ? $scoreValues->average() : 0.0;
        $overallGradeInfo = $averageScore > 0 ? ScoreGradeSetting::resolveGrade($averageScore, $resolverYearId) : null;

        $rankingData = [
            'rank' => $studentRank !== false ? $studentRank + 1 : null,
            'total' => $totalStudents,
            'total_score' => (float)$scores->sum(),
            'average_score' => round($averageScore, 2),
            'grade' => $overallGradeInfo ? $overallGradeInfo->grade : null,
            'grade_description' => $overallGradeInfo ? $overallGradeInfo->description : null,
        ];

        // Announcements
        $announcements = \App\Models\Educational\Announcement\Announcement::where('is_active', true)
            ->select('id', 'title', 'content', 'type', 'publish_date', 'image')
            ->orderByDesc('publish_date')
            ->take(5)
            ->get();

        return Inertia::render('students/DashboardStudent', [
            'data' => [
                'student' => $student,
                'latestEnrollment' => $selectedEnrollment,
                'timetables' => $timetables->isEmpty() ? null : $timetables,
                'all_subjects' => $all_subjects,
                'announcements' => $announcements,
                'semesters' => $selectedEnrollment->curriculum->semester,
                'ranking' => $rankingData
            ],
            'options' => [
                'history' => $enrollmentHistory
            ],
            'filters' => $filters
        ]);
    }
}
