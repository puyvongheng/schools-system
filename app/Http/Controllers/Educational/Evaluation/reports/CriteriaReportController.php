<?php

namespace App\Http\Controllers\Educational\Evaluation\Reports;

use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Evaluation\EvaluationCriteria;
use App\Models\Educational\Teacher\Teacher;
use App\Traits\HasAcademicPeriodFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class CriteriaReportController extends BaseReportController
{
    use HasAcademicPeriodFilters;

    public function index(Request $request)
    {
        $request = $this->setDefaultAcademicPeriodFilters($request);
        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;
        $criteriaId = $request->criteria_id;

        $academicYears = AcademicYear::getCachedList();
        $semesters = $academicYearId ? Semester::getCachedList($academicYearId) : [];
        $criteriaList = EvaluationCriteria::getCachedList();

        $chartData = [];
        $teacherData = [];

        if ($criteriaId) {
            // Get all evaluations matching the filters
            $evaluationsQuery = DB::table('evaluations')
                ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
                ->join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
                ->where('evaluation_scores.criteria_id', $criteriaId);

            if ($academicYearId) {
                $evaluationsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
            }
            if ($semesterId) {
                $evaluationsQuery->where('evaluation_forms.semester_id', $semesterId);
            }

            // Calculate average score per teacher for this criteria
            $teacherAverages = $evaluationsQuery
                ->select('evaluations.teacher_id', DB::raw('AVG(evaluation_scores.score) as avg_score'), DB::raw('COUNT(evaluation_scores.id) as response_count'))
                ->groupBy('evaluations.teacher_id')
                ->get();

            // Prepare chart data (round to nearest integer for simple distribution)
            $distribution = [
                '1' => 0,
                '2' => 0,
                '3' => 0,
                '4' => 0,
                '5' => 0,
            ];

            $teacherIds = $teacherAverages->pluck('teacher_id')->toArray();
            $teachers = Teacher::with('userInformation')->whereIn('id', $teacherIds)->get()->keyBy('id');

            foreach ($teacherAverages as $stat) {
                $roundedScore = max(1, min(5, (int) round($stat->avg_score)));
                $distribution[$roundedScore]++;

                $t = $teachers->get($stat->teacher_id);
                if ($t) {
                    $teacherData[] = [
                        'id' => $t->id,
                        'name' => $t->userInformation->full_name ?? $t->code,
                        'code' => $t->code,
                        'avatar' => $t->userInformation->avatar ? asset('storage/'.$t->userInformation->avatar) : null,
                        'avg_score' => round($stat->avg_score, 2),
                        'response_count' => $stat->response_count,
                        'grade' => \App\Models\Educational\Evaluation\EvaluationScore::getScoreteacher($stat->avg_score),
                        'grade_color' => \App\Models\Educational\Evaluation\EvaluationScore::getGradeColor($stat->avg_score),
                    ];
                }
            }

            // Format for ApexCharts
            $chartData = [
                'categories' => ['1 ពិន្ទុ', '2 ពិន្ទុ', '3 ពិន្ទុ', '4 ពិន្ទុ', '5 ពិន្ទុ'],
                'series' => [
                    [
                        'name' => 'ចំនួនគ្រូ (Teacher Count)',
                        'data' => array_values($distribution),
                    ],
                ],
            ];

            // Sort teacher data by highest score
            usort($teacherData, function ($a, $b) {
                return $b['avg_score'] <=> $a['avg_score'];
            });
        }

        return Inertia::render('Educational/Evaluation/Reports/CriteriaReport', [
            'academicYears' => $academicYears,
            'semesters' => $semesters,
            'criteriaList' => $criteriaList,
            'filters' => $request->only(['academic_year_id', 'semester_id', 'criteria_id']),
            'chartData' => $chartData,
            'teacherData' => $teacherData,
        ]);
    }
}
