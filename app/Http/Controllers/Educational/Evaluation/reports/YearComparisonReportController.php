<?php

namespace App\Http\Controllers\Educational\Evaluation\Reports;

use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Traits\HasAcademicPeriodFilters;
use App\Traits\HasFacultyFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class YearComparisonReportController extends BaseReportController
{
    use HasAcademicPeriodFilters, HasFacultyFilters;

    public function index(Request $request)
    {
        $request = $this->setDefaultFacultyFilter($request);
        $request = $this->setDefaultAcademicPeriodFilters($request);

        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;
        $faculties = $this->getAuthorizedFaculties();
        $authorizedFacultyIds = $faculties->pluck('id')->toArray();

        $statsQuery = DB::table('evaluation_scores')
            ->join('evaluations', 'evaluation_scores.evaluation_id', '=', 'evaluations.id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->join('teachers', 'evaluations.teacher_id', '=', 'teachers.id')
            ->join('departments', 'teachers.departments_id', '=', 'departments.id')
            ->select(
                'evaluation_forms.year_level',
                DB::raw('AVG(evaluation_scores.score) as student_avg_score'),
                DB::raw('COUNT(DISTINCT evaluations.id) as response_count'),
                DB::raw('SUM(evaluation_scores.score) as total_points')
            )
            ->whereNotNull('evaluation_forms.year_level')
            ->where(function ($q) {
                $q->where('evaluation_forms.evaluator_type', 'student')
                    ->orWhereNull('evaluation_forms.evaluator_type');
            });

        if (! empty($authorizedFacultyIds)) {
            $statsQuery->whereIn('departments.faculty_id', $authorizedFacultyIds);
        }
        if ($academicYearId) {
            $statsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $statsQuery->where('evaluation_forms.semester_id', $semesterId);
        }

        $statsResult = $statsQuery->groupBy('evaluation_forms.year_level')->get()->keyBy('year_level');

        // Limits per year_level
        $limitsQuery = DB::table('evaluation_forms')
            ->join('evaluation_form_teachers', 'evaluation_forms.id', '=', 'evaluation_form_teachers.form_id')
            ->join('teachers', 'evaluation_form_teachers.teacher_id', '=', 'teachers.id')
            ->join('departments', 'teachers.departments_id', '=', 'departments.id')
            ->select(
                'evaluation_forms.year_level',
                DB::raw('SUM(evaluation_forms.response_limit) as student_limit')
            )
            ->whereNotNull('evaluation_forms.year_level')
            ->where(function ($q) {
                $q->where('evaluation_forms.evaluator_type', 'student')
                    ->orWhereNull('evaluation_forms.evaluator_type');
            });

        if (! empty($authorizedFacultyIds)) {
            $limitsQuery->whereIn('departments.faculty_id', $authorizedFacultyIds);
        }
        if ($academicYearId) {
            $limitsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $limitsQuery->where('evaluation_forms.semester_id', $semesterId);
        }

        $limitsResult = $limitsQuery->groupBy('evaluation_forms.year_level')->get()->keyBy('year_level');

        $allYearLevels = DB::table('evaluation_forms')->whereNotNull('year_level')->distinct()->pluck('year_level')->sort()->values();
        if ($allYearLevels->isEmpty()) {
            $allYearLevels = collect([1, 2, 3, 4]);
        }

        $results = collect($allYearLevels)->map(function ($year) use ($statsResult, $limitsResult) {
            $stat = $statsResult->get($year);
            $limit = $limitsResult->get($year);

            return (object) [
                'id' => $year,
                'name' => 'ឆ្នាំទី '.$year,
                'student_avg_score' => $stat ? (float) $stat->student_avg_score : 0,
                'management_avg_score' => 0,
                'avg_score' => $stat ? (float) $stat->student_avg_score : 0,
                'response_count' => $stat ? (int) $stat->response_count : 0,
                'student_response_count' => $stat ? (int) $stat->response_count : 0,
                'management_response_count' => 0,
                'total_points' => $stat ? (float) $stat->total_points : 0,
                'student_limit' => $limit ? (int) $limit->student_limit : 0,
                'management_limit' => 0,
                'total_limit' => $limit ? (int) $limit->student_limit : 0,
            ];
        });

        // Historical Trends (mocked or omitted since it's year level)
        $trends = [];

        // Academic filters
        $academicYears = AcademicYear::getCachedList();
        $semesters = $academicYearId ? Semester::getCachedList($academicYearId) : [];

        return Inertia::render('Educational/Evaluation/Reports/YearComparison', [
            'comparisonData' => $results,
            'trends' => $trends,
            'academicYears' => $academicYears,
            'semesters' => $semesters,
            'filters' => $request->only(['academic_year_id', 'semester_id']),
        ]);
    }

    public function export(Request $request)
    {
        return redirect()->back()->with('success', 'Export coming soon!');
    }
}
