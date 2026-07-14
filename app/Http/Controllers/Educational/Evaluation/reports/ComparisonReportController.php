<?php

namespace App\Http\Controllers\Educational\Evaluation\Reports;

use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Evaluation\EvaluationScore;
use App\Models\Educational\Structure\Faculty; // បន្ថែមការ Use Model នេះ
use App\Services\PdfService;
use App\Traits\HasAcademicPeriodFilters;
use App\Traits\HasFacultyFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ComparisonReportController extends BaseReportController
{
    use HasAcademicPeriodFilters, HasFacultyFilters;

    public function comparison(Request $request)
    {
        $request = $this->setDefaultFacultyFilter($request);
        $request = $this->setDefaultAcademicPeriodFilters($request);

        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;

        // Fetch authorized faculties (so even those with no evaluations are shown)
        $faculties = $this->getAuthorizedFaculties();
        $authorizedFacultyIds = $faculties->pluck('id')->toArray();

        // Calculate Average Scores per Faculty (only those that have evaluations)
        $facultyStats = DB::table('evaluation_scores')
            ->join('evaluations', 'evaluation_scores.evaluation_id', '=', 'evaluations.id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->join('teachers', 'evaluations.teacher_id', '=', 'teachers.id')
            ->join('departments', 'teachers.departments_id', '=', 'departments.id')
            ->join('faculties', 'departments.faculty_id', '=', 'faculties.id')
            ->select(
                'faculties.id',
                'faculties.name',
                DB::raw("AVG(CASE WHEN evaluation_forms.evaluator_type = 'student' OR evaluation_forms.evaluator_type IS NULL THEN evaluation_scores.score END) as student_avg_score"),
                DB::raw("AVG(CASE WHEN evaluation_forms.evaluator_type = 'management' THEN evaluation_scores.score END) as management_avg_score"),
                DB::raw('COUNT(DISTINCT evaluations.id) as response_count'),
                DB::raw("COUNT(DISTINCT CASE WHEN evaluation_forms.evaluator_type = 'management' THEN evaluations.id END) as management_response_count"),
                DB::raw("COUNT(DISTINCT CASE WHEN evaluation_forms.evaluator_type = 'student' OR evaluation_forms.evaluator_type IS NULL THEN evaluations.id END) as student_response_count"),
                DB::raw('SUM(evaluation_scores.score) as total_points')
            );

        if (! empty($authorizedFacultyIds)) {
            $facultyStats->whereIn('faculties.id', $authorizedFacultyIds);
        }
        if ($academicYearId) {
            $facultyStats->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $facultyStats->where('evaluation_forms.semester_id', $semesterId);
        }

        $statsResult = $facultyStats->groupBy('faculties.id', 'faculties.name')->get()->keyBy('id');

        // Calculate limits per faculty
        $facultyLimitsQuery = DB::table('evaluation_forms')
            ->join('evaluation_form_teachers', 'evaluation_forms.id', '=', 'evaluation_form_teachers.form_id')
            ->join('teachers', 'evaluation_form_teachers.teacher_id', '=', 'teachers.id')
            ->join('departments', 'teachers.departments_id', '=', 'departments.id')
            ->join('faculties', 'departments.faculty_id', '=', 'faculties.id')
            ->select(
                'faculties.id',
                DB::raw('SUM(evaluation_forms.response_limit) as total_limit'),
                DB::raw("SUM(CASE WHEN evaluation_forms.evaluator_type = 'management' THEN evaluation_forms.response_limit ELSE 0 END) as management_limit"),
                DB::raw("SUM(CASE WHEN evaluation_forms.evaluator_type = 'student' OR evaluation_forms.evaluator_type IS NULL THEN evaluation_forms.response_limit ELSE 0 END) as student_limit")
            );

        if (! empty($authorizedFacultyIds)) {
            $facultyLimitsQuery->whereIn('faculties.id', $authorizedFacultyIds);
        }
        if ($academicYearId) {
            $facultyLimitsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $facultyLimitsQuery->where('evaluation_forms.semester_id', $semesterId);
        }

        $facultyLimits = $facultyLimitsQuery->groupBy('faculties.id')->get()->keyBy('id');

        // Build results from ALL faculties, merging in stats (faculties with no data still appear as 0)
        $results = $faculties->map(function ($faculty) use ($statsResult, $facultyLimits) {
            $stat = $statsResult->get($faculty->id);
            $limits = $facultyLimits->get($faculty->id);

            $studentAvg = $stat ? (float) ($stat->student_avg_score ?? 0) : 0;
            $managementAvg = $stat ? (float) ($stat->management_avg_score ?? 0) : 0;
            $avgScore = EvaluationScore::calculateWeightedAverage($studentAvg, $managementAvg);

            return (object) [
                'id' => $faculty->id,
                'name' => $faculty->name,
                'student_avg_score' => $studentAvg,
                'management_avg_score' => $managementAvg,
                'avg_score' => $avgScore,
                'response_count' => $stat ? (int) $stat->response_count : 0,
                'student_response_count' => $stat ? (int) $stat->student_response_count : 0,
                'management_response_count' => $stat ? (int) $stat->management_response_count : 0,
                'total_points' => $stat ? (float) $stat->total_points : 0,
                'student_limit' => $limits ? (int) $limits->student_limit : 0,
                'management_limit' => $limits ? (int) $limits->management_limit : 0,
                'total_limit' => $limits ? (int) $limits->total_limit : 0,
            ];
        });

        // Sort by score descending
        $results = $results->sortByDesc('avg_score')->values();

        // Historical Trends
        $trends = DB::table('evaluation_scores')
            ->join('evaluations', 'evaluation_scores.evaluation_id', '=', 'evaluations.id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->join('academic_years', 'evaluation_forms.academic_year_id', '=', 'academic_years.id')
            ->select(
                'academic_years.name as year_name',
                DB::raw('AVG(evaluation_scores.score) as avg_score')
            )
            ->groupBy('academic_years.id', 'academic_years.name')
            ->orderBy('academic_years.name')
            ->get();

        // Academic filters
        $academicYears = AcademicYear::getCachedList();
        $semesters = $academicYearId ? Semester::getCachedList($academicYearId) : [];

        return Inertia::render('Educational/Evaluation/Reports/Comparison', [
            'comparisonData' => $results,
            'trends' => $trends,
            'academicYears' => $academicYears,
            'semesters' => $semesters,
            'filters' => $request->only(['academic_year_id', 'semester_id']),
        ]);
    }

    public function exportComparison(Request $request)
    {
        $request = $this->setDefaultFacultyFilter($request);
        $request = $this->setDefaultAcademicPeriodFilters($request);
        $format = $request->format ?? 'xlsx';
        $filename = 'faculty_comparison_'.date('Y-m-d_His');

        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;

        $faculties = $this->getAuthorizedFaculties();
        $authorizedFacultyIds = $faculties->pluck('id')->toArray();

        $facultyStats = DB::table('evaluation_scores')
            ->join('evaluations', 'evaluation_scores.evaluation_id', '=', 'evaluations.id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->join('teachers', 'evaluations.teacher_id', '=', 'teachers.id')
            ->join('departments', 'teachers.departments_id', '=', 'departments.id')
            ->join('faculties', 'departments.faculty_id', '=', 'faculties.id')
            ->select(
                'faculties.id', // added faculties.id so $item->id works in map below
                'faculties.name',
                DB::raw('AVG(evaluation_scores.score) as avg_score'),
                DB::raw('COUNT(DISTINCT evaluations.id) as response_count'),
                DB::raw("COUNT(DISTINCT CASE WHEN evaluation_forms.evaluator_type = 'management' THEN evaluations.id END) as management_response_count"),
                DB::raw("COUNT(DISTINCT CASE WHEN evaluation_forms.evaluator_type = 'student' OR evaluation_forms.evaluator_type IS NULL THEN evaluations.id END) as student_response_count"),
                DB::raw('SUM(evaluation_scores.score) as total_points')
            );

        if (! empty($authorizedFacultyIds)) {
            $facultyStats->whereIn('faculties.id', $authorizedFacultyIds);
        }
        if ($academicYearId) {
            $facultyStats->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $facultyStats->where('evaluation_forms.semester_id', $semesterId);
        }

        $results = $facultyStats->groupBy('faculties.id', 'faculties.name')
            ->orderBy('avg_score', 'desc')
            ->get();

        // Calculate limits per faculty for export
        $facultyLimitsQuery = DB::table('evaluation_forms')
            ->join('evaluation_form_teachers', 'evaluation_forms.id', '=', 'evaluation_form_teachers.form_id')
            ->join('teachers', 'evaluation_form_teachers.teacher_id', '=', 'teachers.id')
            ->join('departments', 'teachers.departments_id', '=', 'departments.id')
            ->join('faculties', 'departments.faculty_id', '=', 'faculties.id')
            ->select(
                'faculties.id',
                DB::raw('SUM(evaluation_forms.response_limit) as total_limit'),
                DB::raw("SUM(CASE WHEN evaluation_forms.evaluator_type = 'management' THEN evaluation_forms.response_limit ELSE 0 END) as management_limit"),
                DB::raw("SUM(CASE WHEN evaluation_forms.evaluator_type = 'student' OR evaluation_forms.evaluator_type IS NULL THEN evaluation_forms.response_limit ELSE 0 END) as student_limit")
            );

        if (! empty($authorizedFacultyIds)) {
            $facultyLimitsQuery->whereIn('faculties.id', $authorizedFacultyIds);
        }
        if ($academicYearId) {
            $facultyLimitsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $facultyLimitsQuery->where('evaluation_forms.semester_id', $semesterId);
        }

        $facultyLimits = $facultyLimitsQuery->groupBy('faculties.id')->get()->keyBy('id');

        $results = $results->map(function ($item) use ($facultyLimits) {
            $limits = $facultyLimits->get($item->id);
            $item->student_limit = $limits ? (int) $limits->student_limit : 0;
            $item->management_limit = $limits ? (int) $limits->management_limit : 0;
            $item->total_limit = $limits ? (int) $limits->total_limit : 0;

            return $item;
        });

        if ($format === 'pdf') {
            $html = view('Educational.pdf.evaluation.comparison_report', [
                'faculties' => $results,
                'academicYear' => $academicYearId ? AcademicYear::find($academicYearId)->name : 'All',
                'semester' => $semesterId ? Semester::find($semesterId)->name : 'All',
                'exportedBy' => auth()->user()->email ?? 'System',
                'date' => now()->format('d/m/Y'),
            ])->render();

            $mpdf = PdfService::createMpdf(['format' => 'A4-P']);
            $mpdf->SetTitle('របាយការណ៍ប្រៀបធៀបតាមមហាវិទ្យាល័យ');
            $mpdf->WriteHTML($html);

            return $mpdf->Output($filename.'.pdf', 'I');
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\TeacherPerformanceExport($results->map(fn ($r) => [
                'id' => '-',
                'code' => '-',
                'name' => $r->name,
                'gender' => '-',
                'response_count' => $r->response_count,
                'total_score' => $r->total_points,
                'avg_score' => $r->avg_score,
                'grade' => $this->calculateGrade($r->avg_score),
            ])),
            $filename.'.'.$format,
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX
        );
    }
}
