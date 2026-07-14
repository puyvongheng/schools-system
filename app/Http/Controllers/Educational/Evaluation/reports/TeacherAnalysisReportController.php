<?php

namespace App\Http\Controllers\Educational\Evaluation\Reports;

use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Evaluation\Evaluation;
use App\Models\Educational\Evaluation\EvaluationScore;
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

            // Use form_id as the group key (NOT $title) so each class (form) stays separate
            // even when 2 classes share the same subject/major/year/shift
            $formId = $ev->form ? $ev->form->id : 'no_form';
            $groupKey = $formId.'_'.$subjectName;

            if (! isset($groups[$groupKey])) {
                $groups[$groupKey] = [
                    'title' => $title,
                    'form_id' => $formId,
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

        $combinedAvg = EvaluationScore::calculateWeightedAverage($studentAvg, $managementAvg);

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

        $limitsRow = DB::table(DB::raw('('.$distinctFormsSubquery->toSql().') as distinct_forms'))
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

        // Query criteria group averages for this teacher
        $evaluationGroupsQuery = DB::table('evaluation_scores')
            ->join('evaluations', 'evaluation_scores.evaluation_id', '=', 'evaluations.id')
            ->join('evaluation_criteria', 'evaluation_scores.criteria_id', '=', 'evaluation_criteria.id')
            ->join('evaluation_criteria_groups', 'evaluation_criteria.criteria_group_id', '=', 'evaluation_criteria_groups.id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->where('evaluations.teacher_id', $teacher->id);

        if ($academicYearId) {
            $evaluationGroupsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $evaluationGroupsQuery->where('evaluation_forms.semester_id', $semesterId);
        }

        $evaluationGroups = $evaluationGroupsQuery->select(
            'evaluation_criteria_groups.id as group_id',
            'evaluation_criteria_groups.name as name',
            DB::raw('AVG(evaluation_scores.score) as average_score'),
            DB::raw('COUNT(evaluation_scores.id) as response_count')
        )
            ->groupBy('evaluation_criteria_groups.id', 'evaluation_criteria_groups.name')
            ->orderBy('average_score', 'desc')
            ->get();

        $strengths = [];
        $improvements = [];

        // Sort by average_score descending
        $sortedGroups = collect($evaluationGroups)->sortByDesc('average_score');

        foreach ($sortedGroups as $group) {
            $avg = round((float) $group->average_score, 2);
            if ($avg >= 4.0) {
                $strengths[] = [
                    'group_id' => $group->group_id,
                    'name' => $group->name,
                    'score' => $avg,
                    'feedback' => "គ្រូបង្រៀនបង្ហាញសមត្ថភាពដ៏ល្អប្រសើរ និងមានភាពលេចធ្លោខ្លាំងលើផ្នែក «{$group->name}» (មធ្យមភាគ៖ {$avg}/5)",
                ];
            } else {
                $improvements[] = [
                    'group_id' => $group->group_id,
                    'name' => $group->name,
                    'score' => $avg,
                    'feedback' => "គ្រូបង្រៀនគួរតែពង្រឹង និងកែលម្អបន្ថែមលើផ្នែក «{$group->name}» ដើម្បីបង្កើនគុណភាពបង្រៀន (មធ្យមភាគ៖ {$avg}/5)",
                ];
            }
        }

        // If no strengths / improvements are categorized but there are evaluations, assign relative top/bottom
        if ($evaluationGroups->isNotEmpty()) {
            if (empty($strengths)) {
                $topGroup = $sortedGroups->first();
                $avg = round((float) $topGroup->average_score, 2);
                $strengths[] = [
                    'group_id' => $topGroup->group_id,
                    'name' => $topGroup->name,
                    'score' => $avg,
                    'feedback' => "ចំណុចដែលល្អជាងគេបង្គួររបស់គ្រូគឺលើផ្នែក «{$topGroup->name}» (មធ្យមភាគ៖ {$avg}/5)",
                ];
            }
            if (empty($improvements) && $sortedGroups->count() > 1) {
                $lowestGroup = $sortedGroups->last();
                $avg = round((float) $lowestGroup->average_score, 2);
                $improvements[] = [
                    'group_id' => $lowestGroup->group_id,
                    'name' => $lowestGroup->name,
                    'score' => $avg,
                    'feedback' => "ទោះបីជាទទួលបានពិន្ទុល្អគ្រប់ផ្នែក គ្រូអាចបន្តអភិវឌ្ឍបន្ថែមលើផ្នែក «{$lowestGroup->name}» (មធ្យមភាគ៖ {$avg}/5)",
                ];
            }
        }

        $totalResponsesQuery = DB::table('evaluations')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->where('evaluations.teacher_id', $teacher->id);

        if ($academicYearId) {
            $totalResponsesQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $totalResponsesQuery->where('evaluation_forms.semester_id', $semesterId);
        }
        $totalResponses = $totalResponsesQuery->count();

        $evaluationData = [
            'has_evaluations' => $evaluationGroups->isNotEmpty(),
            'groups' => $sortedGroups->map(fn ($item) => (array) $item)->values()->all(),
            'strengths' => $strengths,
            'improvements' => $improvements,
            'total_responses' => $totalResponses,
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
            'multiplication' => EvaluationScore::getMultiplication(),
            'filters' => $request->only(['academic_year_id', 'semester_id']),
            'evaluationData' => $evaluationData,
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

    public function exportSummaryPdf(Request $request, Teacher $teacher)
    {
        ini_set('memory_limit', '512M');
        ini_set('pcre.backtrack_limit', 50000000);
        set_time_limit(300);

        $data = $this->getTeacherData($request, $teacher, false);
        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;

        $academicYearName = $academicYearId ? AcademicYear::find($academicYearId)?->name : 'ទាំងអស់';
        $semesterName = $semesterId ? Semester::find($semesterId)?->name : 'ទាំងអស់';

        // Build criteria group summary from all evaluations
        $criteriaGroups = \App\Models\Educational\Evaluation\EvaluationCriteriaGroup::with('criteria')->orderBy('id')->get();

        // Build per-group averages from criteriaBreakdown
        $criteriaBreakdown = collect($data['criteriaBreakdown']);
        $groupSummary = $criteriaGroups->map(function ($group) use ($criteriaBreakdown) {
            $criteriaIds = $group->criteria->pluck('id');
            $groupScores = $criteriaBreakdown->filter(fn ($c) => $criteriaIds->contains($c->id));
            $studentScores = $groupScores->where('evaluator_type', 'student');
            $managementScores = $groupScores->where('evaluator_type', 'management');
            $studentAvg = $studentScores->count() > 0 ? round($studentScores->avg('avg_score'), 2) : null;
            $managementAvg = $managementScores->count() > 0 ? round($managementScores->avg('avg_score'), 2) : null;

            return [
                'group_name' => $group->name,
                'student_avg' => $studentAvg,
                'management_avg' => $managementAvg,
            ];
        })->values();

        // Collect all comments
        $allStudentComments = [];
        foreach ($data['studentMatrixGroups'] ?? [] as $group) {
            foreach ($group['rows'] ?? [] as $row) {
                if (! empty($row['comments']['good_points']) || ! empty($row['comments']['improvements'])) {
                    $allStudentComments[] = [
                        'good_points' => $row['comments']['good_points'],
                        'improvements' => $row['comments']['improvements'],
                    ];
                }
            }
        }

        $allManagementComments = [];
        foreach ($data['managementMatrixGroups'] ?? [] as $group) {
            foreach ($group['rows'] ?? [] as $row) {
                if (! empty($row['comments']['good_points']) || ! empty($row['comments']['improvements'])) {
                    $allManagementComments[] = [
                        'good_points' => $row['comments']['good_points'],
                        'improvements' => $row['comments']['improvements'],
                    ];
                }
            }
        }

        $html = view('Educational.pdf.evaluation.teacher_summary_report', [
            'data' => $data,
            'academicYear' => $academicYearName,
            'semester' => $semesterName,
            'exportedBy' => auth()->user()->email ?? 'System',
            'date' => now()->format('d/m/Y'),
            'groupSummary' => $groupSummary,
            'allStudentComments' => $allStudentComments,
            'allManagementComments' => $allManagementComments,
            'criteriaGroups' => $criteriaGroups,
        ])->render();

        $mpdf = PdfService::createMpdf(['format' => 'A4-P']);
        $mpdf->SetTitle('សង្ខេបការវាយតម្លៃគ្រូបង្រៀន');
        $mpdf->WriteHTML($html);

        $filename = 'teacher_summary_'.$teacher->code.'_'.date('Y-m-d_His').'.pdf';

        return $mpdf->Output($filename, 'I');
    }

    public function exportSummaryWord(Request $request, Teacher $teacher)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $data = $this->getTeacherData($request, $teacher, false);
        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;

        $academicYearName = $academicYearId ? AcademicYear::find($academicYearId)?->name : 'ទាំងអស់';
        $semesterName = $semesterId ? Semester::find($semesterId)?->name : 'ទាំងអស់';

        $teacher->load('userInformation');
        $scoreSummary = $data['scoreSummary'];
        $subjectBreakdown = collect($data['subjectBreakdown']);
        $multiplication = $data['multiplication'];

        // Build group summary
        $criteriaGroups = \App\Models\Educational\Evaluation\EvaluationCriteriaGroup::with('criteria')->orderBy('id')->get();
        $criteriaBreakdown = collect($data['criteriaBreakdown']);
        $groupSummary = $criteriaGroups->map(function ($group) use ($criteriaBreakdown) {
            $criteriaIds = $group->criteria->pluck('id');
            $groupScores = $criteriaBreakdown->filter(fn ($c) => $criteriaIds->contains($c->id));
            $studentAvg = $groupScores->where('evaluator_type', 'student')->avg('avg_score');
            $managementAvg = $groupScores->where('evaluator_type', 'management')->avg('avg_score');

            return [
                'group_name' => $group->name,
                'student_avg' => $studentAvg ? round($studentAvg, 2) : null,
                'management_avg' => $managementAvg ? round($managementAvg, 2) : null,
            ];
        })->values();

        // Collect comments
        $allStudentComments = [];
        foreach ($data['studentMatrixGroups'] ?? [] as $mg) {
            foreach ($mg['rows'] ?? [] as $row) {
                if (! empty($row['comments']['good_points']) || ! empty($row['comments']['improvements'])) {
                    $allStudentComments[] = $row['comments'];
                }
            }
        }
        $allManagementComments = [];
        foreach ($data['managementMatrixGroups'] ?? [] as $mg) {
            foreach ($mg['rows'] ?? [] as $row) {
                if (! empty($row['comments']['good_points']) || ! empty($row['comments']['improvements'])) {
                    $allManagementComments[] = $row['comments'];
                }
            }
        }

        // ─── Build PHPWord document ────────────────────────────────────
        $phpWord = new \PhpOffice\PhpWord\PhpWord;
        $phpWord->setDefaultFontName('Khmer OS Battambang');
        $phpWord->setDefaultFontSize(11);

        // Page margins (1 inch = 1440 twips, 1cm ≈ 567 twips)
        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'orientation' => 'portrait',
            'marginTop' => 1100,
            'marginBottom' => 1100,
            'marginLeft' => 1440,
            'marginRight' => 1100,
        ]);

        // Styles
        $muolStyle = ['bold' => true, 'size' => 11, 'name' => 'Khmer OS Muol Light', 'color' => '000000'];
        $titleStyle = ['bold' => true, 'size' => 12, 'name' => 'Khmer OS Muol Light', 'color' => '000000'];
        $subtitleStyle = ['bold' => true, 'size' => 10, 'name' => 'Khmer OS Battambang'];
        $sectionStyle = ['bold' => true, 'size' => 11, 'name' => 'Khmer OS Muol Light', 'color' => '000000'];
        $normalStyle = ['size' => 10, 'name' => 'Khmer OS Battambang'];
        $boldStyle = ['bold' => true, 'size' => 10, 'name' => 'Khmer OS Battambang'];
        $centerPara = [
            'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER,
            'spaceAfter' => 0,
            'spaceBefore' => 0,
        ];

        $leftPara = ['alignment' => 'left'];
        $borderStyle = ['borderSize' => 6, 'borderColor' => '333333'];
        $thStyle = ['bold' => true, 'size' => 9, 'name' => 'Khmer OS Muol Light', 'color' => '000000'];

        // ── UNIVERSITY & KINGDOM HEADER ───────────────────────────────
        // ── UNIVERSITY & KINGDOM HEADER ───────────────────────────────
        $headerTable = $section->addTable(['cellMargin' => 0, 'borderSize' => 0, 'borderColor' => 'FFFFFF']);
        $headerRow = $headerTable->addRow(null, ['cantSplit' => true]);

        // ជួរឈរទី ១ (ខាងឆ្វេង) - ឡូហ្គោ និងឈ្មោះសាកលវិទ្យាល័យ
        $leftCell = $headerRow->addCell(3122);
        $logoPath = public_path('img/logo/logo.png');
        if (file_exists($logoPath)) {
            $leftCell->addImage($logoPath, [
                'width' => 50,
                'height' => 50,
                'alignment' => 'center',
            ]);
        }
        $leftCell->addText('សាកលវិទ្យាល័យជាតិមានជ័យ', ['bold' => true, 'size' => 10, 'name' => 'Khmer OS Muol Light', 'color' => '000000'], $centerPara);
        $leftCell->addText('ការិយាល័យធានាគុណភាពផ្ទៃក្នុង');
        $leftCell->addText('3', ['size' => 28, 'name' => 'Tacteing'], $centerPara);

        // ជួរឈរទី ២ (កណ្តាល) - ព្រះរាជាណាចក្រកម្ពុជា
        $middleCell = $headerRow->addCell(3122);
        $middleCell->addText('ព្រះរាជាណាចក្រកម្ពុជា', ['bold' => true, 'size' => 11, 'name' => 'Khmer OS Muol Light', 'color' => '000000'], $centerPara);
        $middleCell->addText('ជាតិ សាសនា ព្រះមហាក្សត្រ', ['bold' => true, 'size' => 10, 'name' => 'Khmer OS Muol Light', 'color' => '000000'], $centerPara);
        $middleCell->addText('3', ['size' => 28, 'name' => 'Tacteing'], $centerPara);

        // ជួរឈរទី ៣ (ខាងស្តាំ) - ទុកទទេ
        $rightCell = $headerRow->addCell(3122);
        $rightCell->addText('', ['size' => 10, 'name' => 'Khmer OS Battambang'], $centerPara);

        // ── TITLE ──────────────────────────────────────────────────────
        $teacherName = $teacher->userInformation->full_name ?? $teacher->code;

        $section->addText('លទ្ធផលនៃការវាយតម្លៃការបង្រៀនរបស់សាស្ត្រាចារ្យ៖ '.$teacherName, $centerPara);
        $section->addText('ឆមាសទី'.$this->toKhmerNumerals($semesterName).' ឆ្នាំសិក្សា '.$this->toKhmerNumerals($academicYearName), $centerPara);

        // ── RETRIEVE PER-SUBJECT PERFORMANCE DATA ───────────────────────
        $subjectDetails = DB::table('evaluation_scores')
            ->join('evaluations', 'evaluation_scores.evaluation_id', '=', 'evaluations.id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->join('evaluation_form_teachers', function ($join) {
                $join->on('evaluations.form_id', '=', 'evaluation_form_teachers.form_id')
                    ->on('evaluations.teacher_id', '=', 'evaluation_form_teachers.teacher_id');
            })
            ->join('subjects', 'evaluation_form_teachers.subject_id', '=', 'subjects.id')
            ->where('evaluations.teacher_id', $teacher->id);

        if ($academicYearId) {
            $subjectDetails->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $subjectDetails->where('evaluation_forms.semester_id', $semesterId);
        }

        $subjectDetails = $subjectDetails->select(
            'subjects.id as subject_id',
            'subjects.name as subject_name',
            'subjects.code as subject_code',
            DB::raw("AVG(CASE WHEN evaluation_forms.evaluator_type = 'student' OR evaluation_forms.evaluator_type IS NULL THEN evaluation_scores.score END) as student_avg"),
            DB::raw("AVG(CASE WHEN evaluation_forms.evaluator_type = 'management' THEN evaluation_scores.score END) as management_avg")
        )
            ->groupBy('subjects.id', 'subjects.name', 'subjects.code')
            ->get();

        foreach ($subjectDetails as $sub) {
            $sub->major_name = DB::table('evaluation_form_teachers')
                ->join('evaluation_forms', 'evaluation_form_teachers.form_id', '=', 'evaluation_forms.id')
                ->join('major_degree_levels', 'evaluation_forms.major_degree_level_id', '=', 'major_degree_levels.id')
                ->join('majors', 'major_degree_levels.major_id', '=', 'majors.id')
                ->where('evaluation_form_teachers.teacher_id', $teacher->id)
                ->where('evaluation_form_teachers.subject_id', $sub->subject_id)
                ->value('majors.name') ?: ($teacher->department ? $teacher->department->name : 'N/A');
        }
        $isSingleMajor = collect($subjectDetails)->pluck('major_name')->unique()->count() <= 1;

        // ── SUBJECTS & RATINGS TABLE ───────────────────────────────────
        $table1 = $section->addTable([
            'cellMargin' => 40,
            'borderSize' => 6,
            'borderColor' => '333333',
            'layout' => 'autofit', // ធ្វើឱ្យ Cell រួញ/ពង្រីក តាមទំហំ Text
            'width' => 5000,       // 5000 ស្មើនឹង 100% នៅក្នុង PhpWord
            'unit' => 'pct',        // គិតជាភាគរយ
        ]);

        $centerPara = [
            'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER,
            'spaceAfter' => 0,
            'spaceBefore' => 0,
        ];

        // Row 1
        $row1 = $table1->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        $row1->addCell(1800, ['vMerge' => 'restart', 'borderSize' => 6, 'borderColor' => '333333', 'bgColor' => 'FFFFFF', 'valign' => 'center'])->addText('ជំនាញ', null, $centerPara);
        $row1->addCell(3400, ['vMerge' => 'restart', 'borderSize' => 6, 'borderColor' => '333333', 'bgColor' => 'FFFFFF', 'valign' => 'center'])->addText('មុខវិជ្ជា', null, $centerPara);
        $row1->addCell(3200, ['gridSpan' => 3, 'borderSize' => 6, 'borderColor' => '333333', 'bgColor' => 'FFFFFF', 'valign' => 'center'])->addText('ពិន្ទុទទួលបាន', null, $centerPara);

        // Row 2
        $row2 = $table1->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        $row2->addCell(1800, ['vMerge' => 'continue', 'borderSize' => 6, 'borderColor' => '333333', 'bgColor' => 'FFFFFF']);
        $row2->addCell(3400, ['vMerge' => 'continue', 'borderSize' => 6, 'borderColor' => '333333', 'bgColor' => 'FFFFFF']);
        $row2->addCell(900, ['borderSize' => 6, 'borderColor' => '333333', 'bgColor' => 'FFFFFF', 'valign' => 'center'])->addText('និស្សិត', null, $centerPara);
        $row2->addCell(900, ['borderSize' => 6, 'borderColor' => '333333', 'bgColor' => 'FFFFFF', 'valign' => 'center'])->addText('ថ្នាក់ដឹកនាំ', null, $centerPara);
        $row2->addCell(1400, ['borderSize' => 6, 'borderColor' => '333333', 'bgColor' => 'FFFFFF', 'valign' => 'center'])->addText('មធ្យមរួម', null, $centerPara);

        // Data Rows
        if ($subjectDetails->isEmpty()) {
            $row = $table1->addRow(null, ['cantSplit' => true]);
            $row->addCell(9200, $borderStyle)->addText('គ្មានទិន្នន័យ', $normalStyle, $centerPara);
        } else {
            $overallStudentAvg = $scoreSummary['student_avg'] ? (float) $scoreSummary['student_avg'] : 0;
            $overallManagementAvg = $scoreSummary['management_avg'] ? (float) $scoreSummary['management_avg'] : 0;
            $overallCombinedAvg = $scoreSummary['combined_avg'] ? (float) $scoreSummary['combined_avg'] : 0;

            $overallStudentAvgText = $overallStudentAvg > 0 ? number_format($overallStudentAvg, 2) : '';
            $overallManagementAvgText = $overallManagementAvg > 0 ? number_format($overallManagementAvg, 2) : '';
            $overallCombinedAvgText = $overallCombinedAvg > 0 ? number_format($overallCombinedAvg, 2) : '';

            foreach ($subjectDetails as $index => $sub) {
                $row = $table1->addRow(null, ['cantSplit' => true]);
                if ($isSingleMajor) {
                    if ($index === 0) {
                        $row->addCell(1800, array_merge($borderStyle, ['vMerge' => 'restart', 'valign' => 'center']))->addText($sub->major_name, $normalStyle);
                    } else {
                        $row->addCell(1800, array_merge($borderStyle, ['vMerge' => 'continue']));
                    }
                } else {
                    $row->addCell(1800, $borderStyle)->addText($sub->major_name, $normalStyle);
                }
                $row->addCell(3400, $borderStyle)->addText($sub->subject_name, $normalStyle);

                if ($index === 0) {
                    $row->addCell(900, array_merge($borderStyle, ['vMerge' => 'restart', 'valign' => 'center']))->addText($overallStudentAvgText, $normalStyle, $centerPara);
                    $row->addCell(900, array_merge($borderStyle, ['vMerge' => 'restart', 'valign' => 'center']))->addText($overallManagementAvgText, $normalStyle, $centerPara);
                    $row->addCell(1400, array_merge($borderStyle, ['vMerge' => 'restart', 'valign' => 'center']))->addText($overallCombinedAvgText, $boldStyle, $centerPara);
                } else {
                    $row->addCell(900, array_merge($borderStyle, ['vMerge' => 'continue']));
                    $row->addCell(900, array_merge($borderStyle, ['vMerge' => 'continue']));
                    $row->addCell(1400, array_merge($borderStyle, ['vMerge' => 'continue']));
                }
            }
        }

        // ── STUDENT FEEDBACK COMMENTS ─────────────────────────────────
        $studentGoodPoints = [];
        $studentImprovements = [];
        foreach ($allStudentComments as $c) {
            if (! empty($c['good_points'])) {
                $studentGoodPoints[] = trim($c['good_points']);
            }
            if (! empty($c['improvements'])) {
                $studentImprovements[] = trim($c['improvements']);
            }
        }
        $studentGoodPoints = array_unique($studentGoodPoints);
        $studentImprovements = array_unique($studentImprovements);

        // ── MANAGEMENT FEEDBACK COMMENTS ──────────────────────────────
        $mgmtGoodPoints = [];
        $mgmtImprovements = [];
        foreach ($allManagementComments as $c) {
            if (! empty($c['good_points'])) {
                $mgmtGoodPoints[] = trim($c['good_points']);
            }
            if (! empty($c['improvements'])) {
                $mgmtImprovements[] = trim($c['improvements']);
            }
        }

        $mgmtGoodPoints = array_unique($mgmtGoodPoints);
        $mgmtImprovements = array_unique($mgmtImprovements);

        $section->addText('យោបល់ទ្រទ្រង់របស់អង្គភាព ទៅកាន់សាស្ត្រាចារ្យ');
        $mgTable = $section->addTable(['cellMargin' => 50, 'borderSize' => 6, 'borderColor' => '333333']);

        $row = $mgTable->addRow(null, ['cantSplit' => true]);
        $row->addCell(4000, $borderStyle)->addText('១. ចំណុចល្អរបស់គ្រូបង្រៀន');
        $cell = $row->addCell(5200, $borderStyle);

        $cell->addText('ចំណុចខ្លាំង', $boldStyle);
        $hasStrengths = false;
        if (! empty($data['evaluationData']['strengths'])) {
            foreach ($data['evaluationData']['strengths'] as $s) {
                $cell->addText($this->toKhmerNumerals($s['feedback']), $normalStyle);
                $hasStrengths = true;
            }
        }
        if (! $hasStrengths) {
            $cell->addText('—', $normalStyle);
        }

        if (! empty($mgmtGoodPoints)) {
            $cell->addTextBreak(1);
            $cell->addText('មតិយោបល់បន្ថែម៖', $boldStyle);
            foreach ($mgmtGoodPoints as $gp) {
                $cell->addText('• '.$gp, $normalStyle);
            }
        }

        $row = $mgTable->addRow(null, ['cantSplit' => true]);
        $row->addCell(4000, $borderStyle)->addText('២. ចំណុចខ្វះខាត ឬចំណុចកែលម្អ');
        $cell = $row->addCell(5200, $borderStyle);

        $cell->addText('ចំណុចត្រូវកែលម្អ', $boldStyle);
        $hasImprovements = false;
        if (! empty($data['evaluationData']['improvements'])) {
            foreach ($data['evaluationData']['improvements'] as $imp) {
                $cell->addText($this->toKhmerNumerals($imp['feedback']), $normalStyle);
                $hasImprovements = true;
            }
        }
        if (! $hasImprovements) {
            $cell->addText('—', $normalStyle);
        }

        if (! empty($mgmtImprovements)) {
            $cell->addTextBreak(1);
            $cell->addText('មតិយោបល់បន្ថែម៖', $boldStyle);
            foreach ($mgmtImprovements as $imp) {
                $cell->addText('• '.$imp, $normalStyle);
            }
        }

        // ── SIGNATURE ─────────────────────────────────────────────────
        $sigTable =
            $section->addTable(
                [
                    'cellMargin' => 0,
                    'borderSize' => 0,
                    'borderColor' => 'FFFFFF',
                ]
            );

        // រួមបញ្ចូល "បានឃើញ និងឯកភាព" និង "សាកលវិទ្យាធិការ" ក្នុង Cell តែមួយ
        $sigRow = $sigTable->addRow(null, ['cantSplit' => true]);
        $sigRow->addCell(4600)->addText('', $boldStyle, $centerPara);

        // ជួរឈរខាងស្តាំសម្រាប់ ថ្ងៃខែឆ្នាំ និង អនុប្រធាន
        $dayText = $this->toKhmerNumerals(now()->format('d'));
        $monthText = $this->toKhmerNumerals(now()->format('m'));
        $yearText = $this->toKhmerNumerals(now()->format('Y'));
        $dateText = 'បន្ទាយមានជ័យ, ថ្ងៃទី '.$dayText.' ខែ '.$monthText.' ឆ្នាំ '.$yearText.
            "\n".'អនុប្រធានទទួលបន្ទុកការិយាល័យ';

        $sigRow->addCell(4600)->addText($dateText, $normalStyle, $centerPara);

        // ជួរដេកសម្រាប់ទុកចន្លោះហត្ថលេខា (Spacer)
        $seeAndAgreed = 'បានឃើញ និងឯកភាព ';
        $universityRector = 'សាកលវិទ្យាធិការ';
        $sigRow3 = $sigTable->addRow(1200, ['cantSplit' => true]);
        $sigRow3->addCell(4600)->addText($seeAndAgreed."\n".$universityRector, $normalStyle, $centerPara);

        $sigRow3->addCell(4600)->addText('', $normalStyle);

        // ── Stream as .docx ───────────────────────────────────────────
        $filename = 'teacher_summary_'.$teacher->code.'_'.date('Y-m-d_His').'.docx';
        $tempPath = sys_get_temp_dir().'/'.$filename;

        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($tempPath);

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    private function toKhmerNumerals($number)
    {
        $khmerDigits = ['០', '១', '២', '៣', '៤', '៥', '៦', '៧', '៨', '៩'];

        return str_replace(['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], $khmerDigits, (string) $number);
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
