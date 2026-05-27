<?php

namespace App\Http\Controllers\Educational\Ranking;

use App\Http\Controllers\Controller;
use App\Models\Educational\Student\{Student, StudentEnrollment};
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Evaluation\{Evaluation, EvaluationScore};
use App\Models\Educational\Score\Score;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class RankingController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.scores.view', only: ['topStudents', 'exportStudents']),
            new Middleware('permission:academic.teachers.view', only: ['topTeachers']),
        ];
    }
    public function topStudents(Request $request)
    {
        $filters = $request->only(['academic_year_id', 'semester_id']);
        
        // Top Attendance removed
        $topAttendance = collect();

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
            'topAttendance'   => $topAttendance,
            'topScores'       => $topScores,
            'topByCurriculum' => $topByCurriculum,
            'academicYears'   => \App\Models\Educational\Calendar\AcademicYear::all(),
            'semesters'       => \App\Models\Educational\Calendar\Semester::all(),
            'filters'         => $filters
        ]);
    }

    public function exportStudents(Request $request)
    {
        $format   = $request->format ?? 'xlsx';
        $filters  = $request->only(['academic_year_id', 'semester_id']);
        $filename = 'student_rankings_' . date('Ymd_His');

        // Reuse same queries, take more rows for export
        $topAttendance = collect();

        $topScores = Student::with(['userInformation'])
            ->join('student_enrollments', 'students.id', '=', 'student_enrollments.student_id')
            ->join('scores', 'student_enrollments.id', '=', 'scores.student_enrollment_id')
            ->select('students.id', 'students.code', 'students.user_information_id')
            ->selectRaw('AVG(scores.score) as average_score')
            ->whereNull('students.deleted_at')
            ->when($filters['academic_year_id'] ?? null, fn($q, $id) => $q->where('student_enrollments.academic_year_id', $id))
            ->when($filters['semester_id'] ?? null,      fn($q, $id) => $q->where('student_enrollments.semester_id', $id))
            ->groupBy('students.id', 'students.code', 'students.user_information_id')
            ->orderByDesc('average_score')
            ->take(50)->get();

        if ($format === 'pdf') {
            $html = view('Educational.pdf.ranking.student_ranking', [
                'topAttendance' => $topAttendance,
                'topScores'     => $topScores,
                'academicYear'  => isset($filters['academic_year_id'])
                    ? \App\Models\Educational\Calendar\AcademicYear::find($filters['academic_year_id'])?->name ?? 'All' : 'All',
                'semester'      => isset($filters['semester_id'])
                    ? \App\Models\Educational\Calendar\Semester::find($filters['semester_id'])?->name ?? 'All' : 'All',
                'exportedBy'    => auth()->user()->email ?? 'System',
                'date'          => now()->format('d/m/Y'),
            ])->render();

            $mpdf = \App\Services\PdfService::createMpdf(['format' => 'A4-L']);
            $mpdf->SetTitle('Student Rankings');
            $mpdf->WriteHTML($html);
            return $mpdf->Output($filename . '.pdf', 'I');
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\StudentRankingExport($topAttendance, $topScores),
            $filename . '.' . $format,
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function topTeachers(Request $request)
    {
        $filters = $request->only(['academic_year_id', 'semester_id']);

        // Top Teaching Load removed
        $topTeaching = collect();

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
