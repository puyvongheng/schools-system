<?php

namespace App\Http\Controllers\Educational\Evaluation\Reports;

use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Evaluation\Evaluation;
use App\Models\Educational\Structure\Faculty;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use App\Services\PdfService;

    use App\Traits\HasAcademicPeriodFilters;

  

class TeacherReportController extends BaseReportController
{
      use HasAcademicPeriodFilters;

    public function index(Request $request)
    {

        $request = $this->setDefaultAcademicPeriodFilters($request);

        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;
        $facultyId = $this->getAuthorizedFacultyId($request->faculty_id);

        $departmentId = $request->department_id ? (int)$request->department_id : null;

        // Base query for teachers
        $teachersQuery = Teacher::with(['userInformation']);

        if ($departmentId) {
            $teachersQuery->where('departments_id', $departmentId);
        } elseif ($facultyId) {
            $teachersQuery->whereHas('department', function ($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId);
            });
        }
        $validTeacherIds = ($departmentId || $facultyId) ? (clone $teachersQuery)->pluck('id') : collect();

        // Aggregate evaluation statistics
        $statsQuery = Evaluation::join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->select(
                'evaluations.teacher_id',
                DB::raw('COUNT(DISTINCT evaluations.id) as response_count'),
                DB::raw('SUM(evaluation_scores.score) as total_score'),
                DB::raw("COUNT(DISTINCT CASE WHEN evaluation_forms.evaluator_type = 'student' OR evaluation_forms.evaluator_type IS NULL THEN evaluations.id END) as student_response_count"),
                DB::raw("COUNT(DISTINCT CASE WHEN evaluation_forms.evaluator_type = 'management' THEN evaluations.id END) as management_response_count"),
                DB::raw("AVG(CASE WHEN evaluation_forms.evaluator_type = 'student' OR evaluation_forms.evaluator_type IS NULL THEN evaluation_scores.score END) as student_avg"),
                DB::raw("AVG(CASE WHEN evaluation_forms.evaluator_type = 'management' THEN evaluation_scores.score END) as management_avg")
            );

        if ($academicYearId) {
            $statsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $statsQuery->where('evaluation_forms.semester_id', $semesterId);
        }

        if ($departmentId || $facultyId) {
            $statsQuery->whereIn('evaluations.teacher_id', $validTeacherIds);
        }

        $stats = $statsQuery->groupBy('evaluations.teacher_id')->get()->keyBy('teacher_id');

        $limitsQuery = DB::table('evaluation_form_teachers')
            ->join('evaluation_forms', 'evaluation_form_teachers.form_id', '=', 'evaluation_forms.id')
            ->select(
                'evaluation_form_teachers.teacher_id',
                DB::raw("SUM(CASE WHEN evaluation_forms.evaluator_type = 'student' OR evaluation_forms.evaluator_type IS NULL THEN evaluation_forms.response_limit ELSE 0 END) as student_limit"),
                DB::raw("SUM(CASE WHEN evaluation_forms.evaluator_type = 'management' THEN evaluation_forms.response_limit ELSE 0 END) as management_limit")
            );

        if ($academicYearId) {
            $limitsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $limitsQuery->where('evaluation_forms.semester_id', $semesterId);
        }
        $limits = $limitsQuery->groupBy('evaluation_form_teachers.teacher_id')->get()->keyBy('teacher_id');


        // Fetch data for filters
        $academicYears = AcademicYear::getCachedList();
        $semesters = $academicYearId ? Semester::getCachedList($academicYearId) : [];
        // $faculties = Faculty::getCachedList();

                  $user = auth()->user();

        // ១. ឆែកលក្ខខណ្ឌថាគាត់ជា User ធម្មតាដែលត្រូវលាក់/Filter Faculty មែនទេ
        if ($user && !$user->can('system.users.bypass_faculty_filter') && $user->faculty_id) {
            // ចាប់យកតែ Faculty ណាដែលជារបស់គាត់ផ្ទាល់
            $faculties = Faculty::where('id', $user->faculty_id)->select('id', 'name')->get();
        } else {
            // ២. បើគាត់ជា Admin ឬមានសិទ្ធិ Bypass គឺឲ្យឃើញទាំងអស់ (អាចទាញពី Cache រួមបាន)
            $faculties
              = Faculty::getCachedList();
          
            
        }


        $departmentsQuery = \App\Models\Educational\Structure\Department::select('id', 'name', 'faculty_id');
        if ($facultyId) {
            $departmentsQuery->where('faculty_id', $facultyId);
        }
        $departments = $departmentsQuery->orderBy('name')->get();

        // Map statistics to teachers
        $teacherData = $teachersQuery->get()->map(function($teacher) use ($stats, $limits) {
            $s = $stats->get($teacher->id);
            $l = $limits->get($teacher->id);
            
            $studentAvg = $s ? (float)$s->student_avg : 0;
            $managementAvg = $s ? (float)$s->management_avg : 0;

            if ($studentAvg > 0 && $managementAvg > 0) {
                $avg = ($studentAvg * 3 + $managementAvg * 5) / 8;
            } elseif ($studentAvg > 0) {
                $avg = $studentAvg;
            } elseif ($managementAvg > 0) {
                $avg = $managementAvg;
            } else {
                $avg = 0;
            }

            return [
                'id' => $teacher->id,
                'code' => $teacher->code,
                'name' => $teacher->userInformation->full_name ?? $teacher->code,
                'avatar' => $teacher->userInformation->avatar ? asset('storage/' . $teacher->userInformation->avatar) : null,
                'gender' => $teacher->userInformation->gender ?? 'N/A',
                'response_count' => $s ? (int)$s->response_count : 0,
                'total_score' => $s ? (float)$s->total_score : 0,
                'student_response_count' => $s ? (int)$s->student_response_count : 0,
                'management_response_count' => $s ? (int)$s->management_response_count : 0,
                'student_limit' => $l ? (int)$l->student_limit : 0,
                'management_limit' => $l ? (int)$l->management_limit : 0,
                'student_avg' => number_format($studentAvg, 2),
                'management_avg' => number_format($managementAvg, 2),
                'avg_score' => (float)$avg,
                'grade' => \App\Models\Educational\Evaluation\EvaluationScore::getScoreteacher($avg),
                'grade_color' => $this->getGradeColor($avg),
            ];
        })->sortByDesc('avg_score')->values();

        // 1. Grade Distribution
        $gradeDistribution = collect($teacherData)->groupBy('grade')->map(fn($group) => $group->count());

        // 2. Top 5 Teachers for Bar Chart
        $top5Teachers = collect($teacherData)->take(5)->values();

        return Inertia::render('Educational/Evaluation/Reports/TeacherReport', [
            'teachers' => $teacherData,
            'gradeDistribution' => $gradeDistribution,
            'top5Teachers' => $top5Teachers,
            'academicYears' => $academicYears,
            'semesters' => $semesters,
            'faculties' => $faculties,
            'departments' => $departments,
            'filters' => $request->only(['academic_year_id', 'semester_id', 'faculty_id', 'department_id']),
        ]);
    }

    public function export(Request $request)
    {
        $format = $request->format ?? 'xlsx';
        $filename = 'teacher_performance_report_' . date('Y-m-d_His');

        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;
        $facultyId = $this->getAuthorizedFacultyId($request->faculty_id);

        $departmentId = $request->department_id ? (int)$request->department_id : null;

        // Replicate logic from index to get the same data
        $teachersQuery = Teacher::with(['userInformation']);
        if ($departmentId) {
            $teachersQuery->where('departments_id', $departmentId);
        } elseif ($facultyId) {
            $teachersQuery->whereHas('department', function ($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId);
            });
        }
        $validTeacherIds = ($departmentId || $facultyId) ? (clone $teachersQuery)->pluck('id') : collect();

        $statsQuery = Evaluation::join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->select(
                'evaluations.teacher_id',
                DB::raw('COUNT(DISTINCT evaluations.id) as response_count'),
                DB::raw('SUM(evaluation_scores.score) as total_score'),
                DB::raw("COUNT(DISTINCT CASE WHEN evaluation_forms.evaluator_type = 'student' OR evaluation_forms.evaluator_type IS NULL THEN evaluations.id END) as student_response_count"),
                DB::raw("COUNT(DISTINCT CASE WHEN evaluation_forms.evaluator_type = 'management' THEN evaluations.id END) as management_response_count"),
                DB::raw("AVG(CASE WHEN evaluation_forms.evaluator_type = 'student' OR evaluation_forms.evaluator_type IS NULL THEN evaluation_scores.score END) as student_avg"),
                DB::raw("AVG(CASE WHEN evaluation_forms.evaluator_type = 'management' THEN evaluation_scores.score END) as management_avg")
            );

        if ($academicYearId) {
            $statsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $statsQuery->where('evaluation_forms.semester_id', $semesterId);
        }
        if ($departmentId || $facultyId) {
            $statsQuery->whereIn('evaluations.teacher_id', $validTeacherIds);
        }
        $stats = $statsQuery->groupBy('evaluations.teacher_id')->get()->keyBy('teacher_id');

        $limitsQuery = DB::table('evaluation_form_teachers')
            ->join('evaluation_forms', 'evaluation_form_teachers.form_id', '=', 'evaluation_forms.id')
            ->select(
                'evaluation_form_teachers.teacher_id',
                DB::raw("SUM(CASE WHEN evaluation_forms.evaluator_type = 'student' OR evaluation_forms.evaluator_type IS NULL THEN evaluation_forms.response_limit ELSE 0 END) as student_limit"),
                DB::raw("SUM(CASE WHEN evaluation_forms.evaluator_type = 'management' THEN evaluation_forms.response_limit ELSE 0 END) as management_limit")
            );

        if ($academicYearId) {
            $limitsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $limitsQuery->where('evaluation_forms.semester_id', $semesterId);
        }
        $limits = $limitsQuery->groupBy('evaluation_form_teachers.teacher_id')->get()->keyBy('teacher_id');

        $teacherData = $teachersQuery->get()->map(function($teacher) use ($stats, $limits) {
            $s = $stats->get($teacher->id);
            $l = $limits->get($teacher->id);

            $studentAvg = $s ? (float)$s->student_avg : 0;
            $managementAvg = $s ? (float)$s->management_avg : 0;

            if ($studentAvg > 0 && $managementAvg > 0) {
                $avg = ($studentAvg * 3 + $managementAvg * 5) / 8;
            } elseif ($studentAvg > 0) {
                $avg = $studentAvg;
            } elseif ($managementAvg > 0) {
                $avg = $managementAvg;
            } else {
                $avg = 0;
            }

            return [
                'code' => $teacher->code,
                'name' => $teacher->userInformation->full_name ?? $teacher->code,
                'gender' => $teacher->userInformation->gender ?? 'N/A',
                'student_participation' => ($s ? (int)$s->student_response_count : 0) . ' / ' . ($l ? (int)$l->student_limit : 0),
                'management_participation' => ($s ? (int)$s->management_response_count : 0) . ' / ' . ($l ? (int)$l->management_limit : 0),
                'response_count' => $s ? (int)$s->response_count : 0,
                'total_score' => $s ? (float)$s->total_score : 0,
                'avg_score' => (float)$avg,
                'grade' => \App\Models\Educational\Evaluation\EvaluationScore::getScoreteacher($avg),
            ];
        })->sortByDesc('avg_score')->values();

        if ($format === 'pdf') {
            $html = view('Educational.pdf.evaluation.performance_report', [
                'teachers' => $teacherData,
                'academicYear' => $academicYearId ? AcademicYear::find($academicYearId)->name : 'All',
                'semester' => $semesterId ? Semester::find($semesterId)->name : 'All',
                'faculty' => $facultyId ? Faculty::find($facultyId)->name : 'All Faculties',
                'exportedBy' => auth()->user()->email ?? 'System',
                'date' => now()->format('d/m/Y'),
            ])->render();

            $mpdf = PdfService::createMpdf(['format' => 'A4-P']);
            $mpdf->SetTitle('របាយការណ៍វាយតម្លៃគ្រូបង្រៀន');
            $mpdf->WriteHTML($html);
            return $mpdf->Output($filename . '.pdf', 'I');
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\TeacherPerformanceExport($teacherData), 
            $filename . '.' . $format,
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX
        );
    }
}
