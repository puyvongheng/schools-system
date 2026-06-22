<?php

namespace App\Http\Controllers\Educational\Evaluation\Reports;

use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Evaluation\Evaluation;
use App\Models\Educational\Teacher\Teacher;
use App\Services\PdfService;
use App\Traits\HasAcademicPeriodFilters;
use App\Models\Educational\Evaluation\EvaluationScore;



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

            // Use form_id as the group key (NOT $title) so each class (form) stays separate
            // even when 2 classes share the same subject/major/year/shift
            $formId = $ev->form ? $ev->form->id : 'no_form';
            $groupKey = $formId . '_' . $subjectName;

            if (! isset($groups[$groupKey])) {
                $groups[$groupKey] = [
                    'title'       => $title,
                    'form_id'     => $formId,
                    'evaluations' => [],
                ];
            }
            $groups[$groupKey]['evaluations'][] = $ev;
        }

        // If duplicate display titles exist (same subject+class info), disambiguate with a counter
        $titleCount = [];
        foreach ($groups as &$grp) {
            $titleCount[$grp['title']] = ($titleCount[$grp['title']] ?? 0) + 1;
        }
        unset($grp);

        $titleSeen = [];
        foreach ($groups as &$grp) {
            if ($titleCount[$grp['title']] > 1) {
                $titleSeen[$grp['title']] = ($titleSeen[$grp['title']] ?? 0) + 1;
                $grp['title'] .= ' [ថ្នាក់ '.$titleSeen[$grp['title']].']';
            }
        }
        unset($grp);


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

    public function getTeacherData(Request $request, Teacher $teacher, $paginate = true)
    {

        $request = $this->setDefaultAcademicPeriodFilters($request);
        $teacher->load(['userInformation']);
        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;
        $page = $request->input('page', 1);
        $perPage = 100; // Paginate matrix data

        // Get evaluations for this teacher (pagination for matrix view)
        $evaluationsQuery = Evaluation::where('teacher_id', $teacher->id);

        if ($academicYearId) {
            $evaluationsQuery->whereHas('form', fn ($q) => $q->where('academic_year_id', $academicYearId));
        }
        if ($semesterId) {
            $evaluationsQuery->whereHas('form', fn ($q) => $q->where('semester_id', $semesterId));
        }

        // Total count for statistics
        $totalEvaluations = $evaluationsQuery->count();

        // Paginated evaluations for matrix display (or all for export)
        if ($paginate) {
            $evaluations = $evaluationsQuery
                ->with(['scores.criteria', 'form.academicYear', 'form.semester', 'form.majorDegreeLevel.major', 'form.teachers', 'form.studyShift'])
                ->latest()
                ->paginate($perPage, ['*'], 'page', $page);
            $evaluationsForCalculation = $evaluations->items();
        } else {
            $evaluationsForCalculation = $evaluationsQuery
                ->with(['scores.criteria', 'form.academicYear', 'form.semester', 'form.majorDegreeLevel.major', 'form.teachers', 'form.studyShift'])
                ->latest()
                ->get();
            $evaluations = null;
        }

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
                // Use only explicit 'student' type (not IS NULL) to avoid counting NULL-type management forms as student
                DB::raw("COUNT(DISTINCT CASE WHEN evaluation_forms.evaluator_type = 'student' THEN evaluations.id END) as student_response_count"),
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



        $combinedAvg =  EvaluationScore::calculateWeightedAverage($studentAvg, $managementAvg);


        // Use a subquery with DISTINCT form_ids to prevent double-counting response_limit
        // when a teacher has multiple subjects (pivot rows) in the same form
        $distinctFormsSubquery = DB::table('evaluation_form_teachers')
            ->join('evaluation_forms', 'evaluation_form_teachers.form_id', '=', 'evaluation_forms.id')
            ->where('evaluation_form_teachers.teacher_id', $teacher->id)
            ->select('evaluation_forms.id', 'evaluation_forms.evaluator_type', 'evaluation_forms.response_limit')
            ->groupBy('evaluation_forms.id', 'evaluation_forms.evaluator_type', 'evaluation_forms.response_limit');

        if ($academicYearId) {
            $distinctFormsSubquery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $distinctFormsSubquery->where('evaluation_forms.semester_id', $semesterId);
        }

        $limitsRow = DB::table(DB::raw('(' . $distinctFormsSubquery->toSql() . ') as distinct_forms'))
            ->mergeBindings($distinctFormsSubquery)
            ->select(
                DB::raw("SUM(CASE WHEN distinct_forms.evaluator_type = 'management' THEN distinct_forms.response_limit ELSE 0 END) as management_limit"),
                DB::raw("SUM(CASE WHEN distinct_forms.evaluator_type = 'student' OR distinct_forms.evaluator_type IS NULL THEN distinct_forms.response_limit ELSE 0 END) as student_limit")
            )->first();

        $countsQuery = DB::table('evaluation_form_teachers')
            ->join('evaluation_forms', 'evaluation_form_teachers.form_id', '=', 'evaluation_forms.id')
            ->where('evaluation_form_teachers.teacher_id', $teacher->id);
            
        if ($academicYearId) {
            $countsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $countsQuery->where('evaluation_forms.semester_id', $semesterId);
        }

        $totalClassesCount = (clone $countsQuery)->distinct()->count('evaluation_form_teachers.form_id');
        $totalSubjectsCount = (clone $countsQuery)->whereNotNull('evaluation_form_teachers.subject_id')->distinct()->count('evaluation_form_teachers.subject_id');

        $scoreSummary = [
            'student_avg' => round($studentAvg, 2),
            'management_avg' => round($managementAvg, 2),
            'combined_avg' => $combinedAvg,
            'student_response_count' => $scoreRow ? (int) $scoreRow->student_response_count : 0,
            'management_response_count' => $scoreRow ? (int) $scoreRow->management_response_count : 0,
            'student_limit' => $limitsRow ? (int) $limitsRow->student_limit : 0,
            'management_limit' => $limitsRow ? (int) $limitsRow->management_limit : 0,
            'total_classes' => $totalClassesCount,
            'total_subjects' => $totalSubjectsCount,
            'grade' => \App\Models\Educational\Evaluation\EvaluationScore::getScoreteacher($combinedAvg),
        ];

        // Academic filters
        $academicYears = AcademicYear::getCachedList();
        $semesters = $academicYearId ? Semester::getCachedList($academicYearId) : [];

        $studentEvals = collect($evaluationsForCalculation)->filter(fn ($e) => ! $e->form || $e->form->evaluator_type?->value === 'student' || ! $e->form->evaluator_type);
        $managementEvals = collect($evaluationsForCalculation)->filter(fn ($e) => $e->form && $e->form->evaluator_type?->value === 'management');

        $studentMatrixGroups = $this->buildMatrixGroups($studentEvals, $subjectBreakdown, $teacher);
        $managementMatrixGroups = $this->buildMatrixGroups($managementEvals, $subjectBreakdown, $teacher);

        $paginationData = $evaluations ? [
            'current_page' => $evaluations->currentPage(),
            'per_page' => $evaluations->perPage(),
            'total' => $evaluations->total(),
            'last_page' => $evaluations->lastPage(),
            'from' => $evaluations->firstItem(),
            'to' => $evaluations->lastItem(),
        ] : null;

        return [
            'teacher' => [
                'id' => $teacher->id,
                'name' => $teacher->userInformation->full_name ?? $teacher->code,
                'avatar' => $teacher->userInformation->avatar ? asset('storage/'.$teacher->userInformation->avatar) : null,
                'code' => $teacher->code,
            ],
            'evaluations' => $evaluations ? $evaluations->items() : $evaluationsForCalculation, // Return current page items or all
            'pagination' => $paginationData,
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
        // Increase memory and regex limits for large exports (especially for mPDF)
        ini_set('memory_limit', '512M');
        ini_set('pcre.backtrack_limit', 50000000);
        set_time_limit(300); // 5 minutes

        $format = $request->format ?? 'xlsx';
        $filename = 'teacher_analysis_'.$teacher->code.'_'.date('Y-m-d_His');

        // Get all data without pagination for export (gets all 6k+ records)
        $data = $this->getTeacherData($request, $teacher, false);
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

        // Convert data to arrays for Excel export (preserves question objects for template compatibility)
        $exportData = $this->convertDataToArrays($data);

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\TeacherAnalysisExport($exportData, $academicYearName, $semesterName),
            $filename.'.'.$format,
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function convertDataToArrays($data)
    {
        // Convert matrix groups to pure arrays for Excel
        $studentMatrixGroups = $this->convertMatrixGroupsToArrays($data['studentMatrixGroups'] ?? []);
        $managementMatrixGroups = $this->convertMatrixGroupsToArrays($data['managementMatrixGroups'] ?? []);

        // Safe evaluation array conversion
        $evaluations = $data['evaluations'];
        if (is_object($evaluations) && method_exists($evaluations, 'toArray')) {
            $evaluations = $evaluations->toArray();
        } else {
            $evaluations = (array) $evaluations;
        }

        return array_merge($data, [
            'studentMatrixGroups' => $studentMatrixGroups,
            'managementMatrixGroups' => $managementMatrixGroups,
            'evaluations' => $evaluations,
        ]);
    }

    private function convertMatrixGroupsToArrays($groups)
    {
        return array_map(function ($group) {
            return [
                'title' => $group['title'] ?? '',
                'questions' => (array) ($group['questions'] ?? []), // Keep questions as objects
                'rows' => array_map(function ($row) {
                    return [
                        'id' => $row['id'] ?? null,
                        'scores' => (array) ($row['scores'] ?? []),
                        'average' => $row['average'] ?? 0,
                        'comments' => isset($row['comments']) ? [
                            'good_points' => $row['comments']['good_points'] ?? '',
                            'improvements' => $row['comments']['improvements'] ?? '',
                        ] : ['good_points' => '', 'improvements' => ''],
                    ];
                }, (array) ($group['rows'] ?? [])),
                'colStats' => (function ($colStats) {
                    $result = [];
                    foreach ((array) $colStats as $key => $stat) {
                        $result[$key] = [
                            'sum' => $stat['sum'] ?? 0,
                            'total' => $stat['total'] ?? 0,
                            'counts' => $stat['counts'] ?? [],
                            'average' => $stat['average'] ?? 0,
                        ];
                    }
                    return $result;
                })($group['colStats'] ?? []),
                'overallAverage' => (float) ($group['overallAverage'] ?? 0),
            ];
        }, $groups);
    }
}
