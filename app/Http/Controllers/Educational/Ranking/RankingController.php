<?php

namespace App\Http\Controllers\Educational\Ranking;

use App\Http\Controllers\Controller;
use App\Models\Educational\Student\{Student, StudentAttendance, StudentEnrollment};
use App\Models\Educational\Teacher\{Teacher, TeacherAttendance};
use App\Models\Educational\Evaluation\{Evaluation, EvaluationScore};
use App\Models\Educational\Score\Score;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class RankingController extends Controller
{
    public function topStudents(Request $request)
    {
        $filters = $request->only(['academic_year_id', 'semester_id']);
        
        // Top Attendance (Percentage of 'present' sessions)
        $topAttendance = Student::with(['userInformation'])
            ->join('student_enrollments', 'students.id', '=', 'student_enrollments.student_id')
            ->join('student_attendances', 'student_enrollments.id', '=', 'student_attendances.student_enrollment_id')
            ->select('students.id', 'students.code', 'students.user_information_id')
            ->selectRaw('COUNT(student_attendances.id) as total_sessions')
            ->selectRaw("SUM(CASE WHEN student_attendances.status = 'present' THEN 1 ELSE 0 END) as present_count")
            ->selectRaw("(SUM(CASE WHEN student_attendances.status = 'present' THEN 1 ELSE 0 END) * 100.0 / NULLIF(COUNT(student_attendances.id), 0)) as attendance_rate")
            ->whereNull('students.deleted_at')
            ->when($filters['academic_year_id'] ?? null, fn($q, $id) => $q->where('student_enrollments.academic_year_id', $id))
            ->when($filters['semester_id'] ?? null, fn($q, $id) => $q->where('student_enrollments.semester_id', $id))
            ->groupBy('students.id', 'students.code', 'students.user_information_id')
            ->having('total_sessions', '>', 5)
            ->orderByDesc('attendance_rate')
            ->orderByDesc('total_sessions')
            ->take(10)
            ->get();

        // Top Scores (Average score across all subjects)
        $topScores = Student::with(['userInformation'])
            ->join('student_enrollments', 'students.id', '=', 'student_enrollments.student_id')
            ->join('scores', 'student_enrollments.id', '=', 'scores.student_enrollment_id')
            ->select('students.id', 'students.code', 'students.user_information_id')
            ->selectRaw('AVG(scores.score) as average_score')
            ->whereNull('students.deleted_at')
            ->when($filters['academic_year_id'] ?? null, fn($q, $id) => $q->where('student_enrollments.academic_year_id', $id))
            ->when($filters['semester_id'] ?? null, fn($q, $id) => $q->where('student_enrollments.semester_id', $id))
            ->groupBy('students.id', 'students.code', 'students.user_information_id')
            ->orderByDesc('average_score')
            ->take(10)
            ->get();

        // Top Students by Curriculum (Best student in each major/degree)
        $topByCurriculum = Student::with(['userInformation'])
            ->join('student_enrollments', 'students.id', '=', 'student_enrollments.student_id')
            ->join('scores', 'student_enrollments.id', '=', 'scores.student_enrollment_id')
            ->join('curriculums', 'student_enrollments.curriculum_id', '=', 'curriculums.id')
            ->leftJoin('major_degree_levels', 'curriculums.major_degree_level_id', '=', 'major_degree_levels.id')
            ->leftJoin('majors', 'major_degree_levels.major_id', '=', 'majors.id')
            ->leftJoin('degree_levels', 'major_degree_levels.degree_level_id', '=', 'degree_levels.id')
            ->select(
                'students.id', 
                'students.code', 
                'students.user_information_id', 
                'curriculums.id as curriculum_id', 
                'curriculums.name as curriculum_display_name',
                'majors.name as major_name',
                'degree_levels.name as degree_name'
            )
            ->selectRaw('AVG(scores.score) as average_score')
            ->whereNull('students.deleted_at')
            ->when($filters['academic_year_id'] ?? null, fn($q, $id) => $q->where('student_enrollments.academic_year_id', $id))
            ->when($filters['semester_id'] ?? null, fn($q, $id) => $q->where('student_enrollments.semester_id', $id))
            ->groupBy(
                'students.id', 
                'students.code', 
                'students.user_information_id', 
                'curriculums.id', 
                'curriculums.name', 
                'majors.name', 
                'degree_levels.name'
            )
            ->get()
            ->groupBy('curriculum_id')
            ->map(function($students) {
                return $students->sortByDesc('average_score')->first();
            })
            ->values();

        return Inertia::render('Educational/Ranking/TopStudents', [
            'topAttendance' => $topAttendance,
            'topScores' => $topScores,
            'topByCurriculum' => $topByCurriculum,
            'academicYears' => \App\Models\Educational\Calendar\AcademicYear::all(),
            'semesters' => \App\Models\Educational\Calendar\Semester::all(),
            'filters' => $filters
        ]);
    }

    public function topTeachers(Request $request)
    {
        $filters = $request->only(['academic_year_id', 'semester_id']);

        // Top Teaching Load (Total sessions taught)
        $topTeaching = Teacher::with(['userInformation'])
            ->join('teacher_attendances', 'teachers.id', '=', 'teacher_attendances.teacher_id')
            ->select('teachers.id', 'teachers.code', 'teachers.user_information_id')
            ->selectRaw('COUNT(teacher_attendances.id) as total_sessions')
            ->selectRaw('SUM(teacher_attendances.duration_minutes) as total_minutes')
            ->when($filters['academic_year_id'] ?? null, fn($q, $id) => $q->where('teacher_attendances.academic_year_id', $id))
            ->when($filters['semester_id'] ?? null, fn($q, $id) => $q->where('teacher_attendances.semester_id', $id))
            ->groupBy('teachers.id', 'teachers.code', 'teachers.user_information_id')
            ->orderByDesc('total_sessions')
            ->take(10)
            ->get();

        // Top Evaluations (Average score from students)
        $topEvaluations = Teacher::with(['userInformation'])
            ->join('evaluations', 'teachers.id', '=', 'evaluations.teacher_id')
            ->join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
            ->select('teachers.id', 'teachers.code', 'teachers.user_information_id')
            ->selectRaw('AVG(evaluation_scores.score) as average_eval_score')
            ->selectRaw('COUNT(DISTINCT evaluations.id) as total_evaluations')
            ->when($filters['academic_year_id'] ?? null, fn($q, $id) => $q->where('evaluations.academic_year_id', $id))
            ->when($filters['semester_id'] ?? null, fn($q, $id) => $q->where('evaluations.semester_id', $id))
            ->groupBy('teachers.id', 'teachers.code', 'teachers.user_information_id')
            ->having('total_evaluations', '>', 3)
            ->orderByDesc('average_eval_score')
            ->take(10)
            ->get();

        return Inertia::render('Educational/Ranking/TopTeachers', [
            'topTeaching' => $topTeaching,
            'topEvaluations' => $topEvaluations,
            'academicYears' => \App\Models\Educational\Calendar\AcademicYear::all(),
            'semesters' => \App\Models\Educational\Calendar\Semester::all(),
            'filters' => $filters
        ]);
    }
}
