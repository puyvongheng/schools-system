<?php

namespace App\Http\Controllers\Educational\Evaluation\Reports;

use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Evaluation\Evaluation;
use App\Models\Educational\Teacher\Teacher;
use App\Services\PdfService;
use App\Traits\HasAcademicPeriodFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TeacherAnalysisReportController extends BaseReportController
{
    use HasAcademicPeriodFilters;

    private function buildMatrixGroups($evaluations, $subjectBreakdown, $teacher)
    {
        $groups = [];

        foreach ($evaluations as $ev) {
            $subjectName = 'N/A';
            if ($ev->form && $ev->form->teachers) {
                $pivot = $ev->form->teachers->firstWhere('id', $teacher->id)?->pivot;
                if ($pivot && $subjectBreakdown) {
                    $subj = collect($subjectBreakdown)->firstWhere('subject_id', $pivot->subject_id);
                    if ($subj) {
                        $subjectName = $subj->subject_name;
                    }
                }
            }

            $title = 'មុខវិជ្ជា៖ '.$subjectName;
            if ($ev->form && $ev->form->evaluator_type === 'student') {
                $yearSem = '';
                if ($ev->form->majorDegreeLevel && $ev->form->majorDegreeLevel->major) {
                    $yearSem .= $ev->form->majorDegreeLevel->major->name.' ';
                }
                if ($ev->form->year_level) {
                    $yearSem .= 'Year '.$ev->form->year_level.' ';
                }
                if ($ev->form->studyShift) {
                    $yearSem .= 'Shift '.$ev->form->studyShift->name;
                }
                if ($yearSem) {
                    $title .= ' ('.trim($yearSem).')';
                }
            }

            if (! isset($groups[$title])) {
                $groups[$title] = [
                    'title' => $title,
                    'evaluations' => [],
                ];
            }
            $groups[$title]['evaluations'][] = $ev;
        }

        $result = [];
        foreach ($groups as $grp) {
            $qMap = [];
            foreach ($grp['evaluations'] as $ev) {
                foreach ($ev->scores as $s) {
                    if ($s->criteria) {
                        $qMap[$s->criteria->id] = clone $s->criteria;
                    }
                }
            }

            // Sort questions
            usort($qMap, function ($a, $b) {
                $numA = intval(preg_replace('/[^0-9]/', '', $a->code)) ?: $a->id;
                $numB = intval(preg_replace('/[^0-9]/', '', $b->code)) ?: $b->id;

                return $numA <=> $numB;
            });

            foreach ($qMap as $i => $q) {
                $q->indexStr = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
            }

            $rows = [];
            foreach ($grp['evaluations'] as $ev) {
                $scores = [];
                $total = 0;
                $count = 0;
                foreach ($ev->scores as $s) {
                    $scores[$s->criteria_id] = $s->score;
                    $total += $s->score;
                    $count++;
                }
                $rows[] = [
                    'id' => $ev->id,
                    'scores' => $scores,
                    'average' => $count > 0 ? $total / $count : 0,
                    'comments' => [
                        'good_points' => $ev->good_points,
                        'improvements' => $ev->improvements,
                    ],
                ];
            }

            $colStats = [];
            foreach ($qMap as $q) {
                $sum = 0;
                $total = 0;
                $counts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
                foreach ($rows as $r) {
                    $score = isset($r['scores'][$q->id]) ? (float) $r['scores'][$q->id] : 0;
                    if ($score > 0) {
                        $sum += $score;
                        $total++;
                        $roundedScore = (int) round($score);
                        if (isset($counts[$roundedScore])) {
                            $counts[$roundedScore]++;
                        }
                    }
                }
                $colStats[$q->id] = [
                    'sum' => $sum,
                    'total' => $total,
                    'counts' => $counts,
                    'average' => $total > 0 ? $sum / $total : 0,
                ];
            }

            $grandTotal = 0;
            $grandCount = 0;
            foreach ($rows as $r) {
                if ($r['average'] > 0) {
                    $grandTotal += $r['average'];
                    $grandCount++;
                }
            }
            $overallAverage = $grandCount > 0 ? $grandTotal / $grandCount : 0;

            $result[] = [
                'title' => $grp['title'],
                'questions' => $qMap,
                'rows' => $rows,
                'colStats' => $colStats,
                'overallAverage' => $overallAverage,
            ];
        }

        return $result;
    }

    private function getTeacherData(Request $request, Teacher $teacher)
    {

        $request = $this->setDefaultAcademicPeriodFilters($request);

        $teacher->load(['userInformation']);
        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;

        // Get evaluations for this teacher
        $evaluationsQuery = Evaluation::where('teacher_id', $teacher->id)
            ->with(['scores.criteria', 'form.academicYear', 'form.semester', 'form.majorDegreeLevel.major', 'form.teachers', 'form.studyShift']);

        if ($academicYearId) {
            $evaluationsQuery->whereHas('form', fn ($q) => $q->where('academic_year_id', $academicYearId));
        }
        if ($semesterId) {
            $evaluationsQuery->whereHas('form', fn ($q) => $q->where('semester_id', $semesterId));
        }

        $evaluations = $evaluationsQuery->latest()->get();

        // Calculate Criteria breakdown
        $criteriaStats = DB::table('evaluation_scores')
            ->join('evaluations', 'evaluation_scores.evaluation_id', '=', 'evaluations.id')
            ->join('evaluation_criteria', 'evaluation_scores.criteria_id', '=', 'evaluation_criteria.id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->where('evaluations.teacher_id', $teacher->id)
            ->select(
                'evaluation_criteria.id',
                'evaluation_criteria.question',
                'evaluation_criteria.code',
                DB::raw("CASE WHEN evaluation_forms.evaluator_type = 'management' THEN 'management' ELSE 'student' END as evaluator_type"),
                DB::raw('AVG(evaluation_scores.score) as avg_score'),
                DB::raw('COUNT(evaluation_scores.id) as response_count')
            );

        if ($academicYearId) {
            $criteriaStats->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $criteriaStats->where('evaluation_forms.semester_id', $semesterId);
        }

        $criteriaBreakdown = $criteriaStats->groupBy('evaluation_criteria.id', 'evaluation_criteria.question', 'evaluation_criteria.code', 'evaluator_type')
            ->orderBy('sort_order', 'asc')
            ->get();
        // Calculate Performance by Class/Major
        $classStats = DB::table('evaluation_scores')
            ->join('evaluations', 'evaluation_scores.evaluation_id', '=', 'evaluations.id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->join('major_degree_levels', 'evaluation_forms.major_degree_level_id', '=', 'major_degree_levels.id')
            ->join('majors', 'major_degree_levels.major_id', '=', 'majors.id')
            ->where('evaluations.teacher_id', $teacher->id)
            ->select(
                'evaluation_forms.id as form_id',
                'evaluation_forms.title as form_title',
                'majors.name as major_name',
                'evaluation_forms.year_level',
                DB::raw('AVG(evaluation_scores.score) as avg_score'),
                DB::raw('COUNT(DISTINCT evaluations.id) as response_count'),
                DB::raw('MAX(evaluation_forms.response_limit) as `limit`')
            );

        if ($academicYearId) {
            $classStats->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $classStats->where('evaluation_forms.semester_id', $semesterId);
        }

        $classBreakdown = $classStats->groupBy('evaluation_forms.id', 'evaluation_forms.title', 'majors.name', 'evaluation_forms.year_level')
            ->orderBy('avg_score', 'desc')
            ->get();

        // Calculate Performance by Subject
        $subjectStats = DB::table('evaluation_scores')
            ->join('evaluations', 'evaluation_scores.evaluation_id', '=', 'evaluations.id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->join('evaluation_form_teachers', function ($join) {
                $join->on('evaluations.form_id', '=', 'evaluation_form_teachers.form_id')
                    ->on('evaluations.teacher_id', '=', 'evaluation_form_teachers.teacher_id');
            })
            ->join('subjects', 'evaluation_form_teachers.subject_id', '=', 'subjects.id')
            ->where('evaluations.teacher_id', $teacher->id)
            ->select(
                'subjects.id as subject_id',
                'subjects.name as subject_name',
                'subjects.code as subject_code',
                DB::raw('AVG(evaluation_scores.score) as avg_score'),
                DB::raw('COUNT(DISTINCT evaluations.id) as response_count')
            );

        if ($academicYearId) {
            $subjectStats->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $subjectStats->where('evaluation_forms.semester_id', $semesterId);
        }

        $subjectBreakdown = $subjectStats->groupBy('subjects.id', 'subjects.name', 'subjects.code')
            ->orderBy('avg_score', 'desc')
            ->get();

        $subjectLimitsQuery = DB::table('evaluation_form_teachers')
            ->join('evaluation_forms', 'evaluation_form_teachers.form_id', '=', 'evaluation_forms.id')
            ->where('evaluation_form_teachers.teacher_id', $teacher->id)
            ->whereNotNull('evaluation_form_teachers.subject_id')
            ->select(
                'evaluation_form_teachers.subject_id',
                DB::raw("SUM(CASE WHEN evaluation_forms.evaluator_type = 'student' OR evaluation_forms.evaluator_type IS NULL THEN evaluation_forms.response_limit ELSE 0 END) as student_limit")
            );

        if ($academicYearId) {
            $subjectLimitsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $subjectLimitsQuery->where('evaluation_forms.semester_id', $semesterId);
        }

        $subjectLimits = $subjectLimitsQuery->groupBy('evaluation_form_teachers.subject_id')->pluck('student_limit', 'subject_id');

        $subjectBreakdown = $subjectBreakdown->map(function ($item) use ($subjectLimits) {
            $item->limit = $subjectLimits->get($item->subject_id) ?? 0;

            return $item;
        })->values();

        // Score Summary — same formula as Rankings page
        $scoreStats = DB::table('evaluation_scores')
            ->join('evaluations', 'evaluation_scores.evaluation_id', '=', 'evaluations.id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->where('evaluations.teacher_id', $teacher->id)
            ->select(
                DB::raw("AVG(CASE WHEN evaluation_forms.evaluator_type = 'student' OR evaluation_forms.evaluator_type IS NULL THEN evaluation_scores.score END) as student_avg"),
                DB::raw("AVG(CASE WHEN evaluation_forms.evaluator_type = 'management' THEN evaluation_scores.score END) as management_avg"),
                DB::raw("COUNT(DISTINCT CASE WHEN evaluation_forms.evaluator_type = 'student' OR evaluation_forms.evaluator_type IS NULL THEN evaluations.id END) as student_response_count"),
                DB::raw("COUNT(DISTINCT CASE WHEN evaluation_forms.evaluator_type = 'management' THEN evaluations.id END) as management_response_count")
            );

        if ($academicYearId) {
            $scoreStats->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $scoreStats->where('evaluation_forms.semester_id', $semesterId);
        }

        $scoreRow = $scoreStats->first();
        $studentAvg = $scoreRow ? (float) $scoreRow->student_avg : 0;
        $managementAvg = $scoreRow ? (float) $scoreRow->management_avg : 0;

        if ($studentAvg > 0 && $managementAvg > 0) {
            $combinedAvg = ($studentAvg * 3 + $managementAvg * 5) / 8;
        } elseif ($studentAvg > 0) {
            $combinedAvg = $studentAvg;
        } elseif ($managementAvg > 0) {
            $combinedAvg = $managementAvg;
        } else {
            $combinedAvg = 0;
        }
        $combinedAvg = round($combinedAvg, 2);

        $limitsQuery = DB::table('evaluation_form_teachers')
            ->join('evaluation_forms', 'evaluation_form_teachers.form_id', '=', 'evaluation_forms.id')
            ->where('evaluation_form_teachers.teacher_id', $teacher->id)
            ->select(
                DB::raw("SUM(CASE WHEN evaluation_forms.evaluator_type = 'management' THEN evaluation_forms.response_limit ELSE 0 END) as management_limit"),
                DB::raw("SUM(CASE WHEN evaluation_forms.evaluator_type = 'student' OR evaluation_forms.evaluator_type IS NULL THEN evaluation_forms.response_limit ELSE 0 END) as student_limit")
            );

        if ($academicYearId) {
            $limitsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $limitsQuery->where('evaluation_forms.semester_id', $semesterId);
        }

        $limitsRow = $limitsQuery->first();

        $scoreSummary = [
            'student_avg' => round($studentAvg, 2),
            'management_avg' => round($managementAvg, 2),
            'combined_avg' => $combinedAvg,
            'student_response_count' => $scoreRow ? (int) $scoreRow->student_response_count : 0,
            'management_response_count' => $scoreRow ? (int) $scoreRow->management_response_count : 0,
            'student_limit' => $limitsRow ? (int) $limitsRow->student_limit : 0,
            'management_limit' => $limitsRow ? (int) $limitsRow->management_limit : 0,
            'grade' => \App\Models\Educational\Evaluation\EvaluationScore::getScoreteacher($combinedAvg),
        ];

        // Academic filters
        $academicYears = AcademicYear::getCachedList();
        $semesters = $academicYearId ? Semester::getCachedList($academicYearId) : [];

        $studentEvals = $evaluations->filter(fn ($e) => ! $e->form || $e->form->evaluator_type === 'student' || ! $e->form->evaluator_type);
        $managementEvals = $evaluations->filter(fn ($e) => $e->form && $e->form->evaluator_type === 'management');

        $studentMatrixGroups = $this->buildMatrixGroups($studentEvals, $subjectBreakdown, $teacher);
        $managementMatrixGroups = $this->buildMatrixGroups($managementEvals, $subjectBreakdown, $teacher);

        return [
            'teacher' => [
                'id' => $teacher->id,
                'name' => $teacher->userInformation->full_name ?? $teacher->code,
                'avatar' => $teacher->userInformation->avatar ? asset('storage/'.$teacher->userInformation->avatar) : null,
                'code' => $teacher->code,
            ],
            'evaluations' => $evaluations,
            'studentMatrixGroups' => $studentMatrixGroups,
            'managementMatrixGroups' => $managementMatrixGroups,
            'criteriaBreakdown' => $criteriaBreakdown,
            'classBreakdown' => $classBreakdown,
            'subjectBreakdown' => $subjectBreakdown,
            'scoreSummary' => $scoreSummary,
            'academicYears' => $academicYears,
            'semesters' => $semesters,
            'filters' => $request->only(['academic_year_id', 'semester_id']),
        ];
    }

    public function teacherAnalysis(Request $request, Teacher $teacher)
    {
        return Inertia::render('Educational/Evaluation/Reports/TeacherAnalysis', $this->getTeacherData($request, $teacher));
    }

    public function teacherChart(Request $request, Teacher $teacher)
    {
        return Inertia::render('Educational/Evaluation/Reports/TeacherChart', $this->getTeacherData($request, $teacher));
    }

    public function exportAnalysis(Request $request, Teacher $teacher)
    {
        $format = $request->format ?? 'xlsx';
        $filename = 'teacher_analysis_'.$teacher->code.'_'.date('Y-m-d_His');

        $data = $this->getTeacherData($request, $teacher);
        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;

        $academicYearName = $academicYearId ? AcademicYear::find($academicYearId)->name : 'All';
        $semesterName = $semesterId ? Semester::find($semesterId)->name : 'All';

        if ($format === 'pdf') {
            $html = view('Educational.pdf.evaluation.teacher_analysis_report', [
                'data' => $data,
                'academicYear' => $academicYearName,
                'semester' => $semesterName,
                'exportedBy' => auth()->user()->email ?? 'System',
                'date' => now()->format('d/m/Y'),
            ])->render();

            $mpdf = PdfService::createMpdf(['format' => 'A4-P']);
            $mpdf->SetTitle('របាយការណ៍ការវិភាគគ្រូបង្រៀន');
            $mpdf->WriteHTML($html);

            return $mpdf->Output($filename.'.pdf', 'I');
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\TeacherAnalysisExport($data, $academicYearName, $semesterName),
            $filename.'.'.$format,
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX
        );
    }
}
