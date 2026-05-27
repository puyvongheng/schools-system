<?php

namespace App\Http\Controllers\Educational\Evaluation;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Evaluation\Evaluation;
use App\Models\Educational\Structure\Faculty;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Structure\Department;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Services\PdfService;

class TeacherPerformanceController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:evaluations.evaluations.view', only: ['index', 'comparison', 'teacherRanking', 'teacherAnalysis', 'export', 'exportRanking', 'exportComparison']),
        ];
    }
    public function index(Request $request)
    {
        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;
        $facultyId = $this->getAuthorizedFacultyId($request->faculty_id);

        // Base query for teachers
        $teachersQuery = Teacher::with(['userInformation']);

        if ($facultyId) {
            $teachersQuery->where('faculty_id', $facultyId);
        }

        // Aggregate evaluation statistics
        $statsQuery = Evaluation::join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->select(
                'evaluations.teacher_id',
                DB::raw('COUNT(DISTINCT evaluations.id) as response_count'),
                DB::raw('SUM(evaluation_scores.score) as total_score'),
                DB::raw('AVG(evaluation_scores.score) as avg_score')
            );

        if ($academicYearId) {
            $statsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $statsQuery->where('evaluation_forms.semester_id', $semesterId);
        }

        if ($facultyId) {
            $statsQuery->whereHas('form.majorDegreeLevel.major.department', function($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId);
            });
        }

        $stats = $statsQuery->groupBy('evaluations.teacher_id')->get()->keyBy('teacher_id');

        // Fetch data for filters
        $academicYears = AcademicYear::getCachedList();
        $semesters = $academicYearId ? Semester::getCachedList($academicYearId) : [];
        $faculties = Faculty::getCachedList();

        // Map statistics to teachers
        $teacherData = $teachersQuery->get()->map(function($teacher) use ($stats) {
            $s = $stats->get($teacher->id);
            $avg = $s ? round($s->avg_score, 2) : 0;
            
            return [
                'id' => $teacher->id,
                'code' => $teacher->code,
                'name' => $teacher->userInformation->full_name ?? $teacher->code,
                'avatar' => $teacher->userInformation->avatar ? asset('storage/' . $teacher->userInformation->avatar) : null,
                'gender' => $teacher->userInformation->gender ?? 'N/A',
                'response_count' => $s ? (int)$s->response_count : 0,
                'total_score' => $s ? (float)$s->total_score : 0,
                'avg_score' => (float)$avg,
                'grade' => $this->calculateGrade($avg),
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
            'filters' => $request->only(['academic_year_id', 'semester_id', 'faculty_id']),
        ]);
    }

    public function comparison(Request $request)
    {
        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;

        // Fetch all faculties
        $authorizedFacultyId = $this->getAuthorizedFacultyId(null);
        $faculties = Faculty::when($authorizedFacultyId, function($q) use ($authorizedFacultyId) {
            return $q->where('id', $authorizedFacultyId);
        })->get();

        // Calculate Average Scores per Faculty
        $facultyStats = DB::table('evaluation_scores')
            ->join('evaluations', 'evaluation_scores.evaluation_id', '=', 'evaluations.id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->join('major_degree_levels', 'evaluation_forms.major_degree_level_id', '=', 'major_degree_levels.id')
            ->join('majors', 'major_degree_levels.major_id', '=', 'majors.id')
            ->join('departments', 'majors.department_id', '=', 'departments.id')
            ->join('faculties', 'departments.faculty_id', '=', 'faculties.id')
            ->select(
                'faculties.id',
                'faculties.name',
                DB::raw('AVG(evaluation_scores.score) as avg_score'),
                DB::raw('COUNT(DISTINCT evaluations.id) as response_count'),
                DB::raw('SUM(evaluation_scores.score) as total_points')
            );

        if ($authorizedFacultyId) {
            $facultyStats->where('faculties.id', $authorizedFacultyId);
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

    public function getComputedTeacherRankings($academicYearId, $semesterId, $facultyId)
    {
        // 1. Overall Student Stats grouped by Teacher only
        $studentStatsQuery = DB::table('evaluations')
            ->join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->where(function($q) {
                $q->where('evaluation_forms.evaluator_type', 'student')
                  ->orWhereNull('evaluation_forms.evaluator_type');
            })
            ->select(
                'evaluations.teacher_id',
                DB::raw('COUNT(DISTINCT evaluations.id) as student_response_count'),
                DB::raw('AVG(evaluation_scores.score) as student_avg')
            );

        if ($academicYearId) {
            $studentStatsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $studentStatsQuery->where('evaluation_forms.semester_id', $semesterId);
        }
        if ($facultyId) {
            $studentStatsQuery->whereExists(function ($query) use ($facultyId) {
                $query->select(DB::raw(1))
                    ->from('major_degree_levels')
                    ->join('majors', 'major_degree_levels.major_id', '=', 'majors.id')
                    ->whereColumn('major_degree_levels.id', 'evaluation_forms.major_degree_level_id')
                    ->where('majors.faculty_id', $facultyId);
            });
        }

        $studentStats = $studentStatsQuery->groupBy('evaluations.teacher_id')->get()->keyBy('teacher_id');

        // 2. Fetch all assigned forms for these teachers
        $assignedTeachersQuery = DB::table('evaluation_form_teachers')
            ->join('evaluation_forms', 'evaluation_form_teachers.form_id', '=', 'evaluation_forms.id')
            ->select('evaluation_form_teachers.teacher_id')
            ->distinct();

        if ($academicYearId) {
            $assignedTeachersQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $assignedTeachersQuery->where('evaluation_forms.semester_id', $semesterId);
        }
        if ($facultyId) {
            $assignedTeachersQuery->whereExists(function ($query) use ($facultyId) {
                $query->select(DB::raw(1))
                    ->from('major_degree_levels')
                    ->join('majors', 'major_degree_levels.major_id', '=', 'majors.id')
                    ->whereColumn('major_degree_levels.id', 'evaluation_forms.major_degree_level_id')
                    ->where('majors.faculty_id', $facultyId);
            });
        }

        $assignedTeacherIds = $assignedTeachersQuery->pluck('teacher_id');

        // 3. Management Stats grouped by teacher
        $managementStatsQuery = DB::table('evaluations')
            ->join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->where('evaluation_forms.evaluator_type', 'management')
            ->select(
                'evaluations.teacher_id',
                DB::raw('COUNT(DISTINCT evaluations.id) as management_response_count'),
                DB::raw('AVG(evaluation_scores.score) as management_avg')
            );

        if ($academicYearId) {
            $managementStatsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $managementStatsQuery->where('evaluation_forms.semester_id', $semesterId);
        }

        $managementStats = $managementStatsQuery->groupBy('evaluations.teacher_id')->get()->keyBy('teacher_id');

        $allTeacherIds = $assignedTeacherIds->merge($managementStats->keys())->unique()->toArray();

        $teachers = Teacher::with(['userInformation'])->whereIn('id', $allTeacherIds)->get()->keyBy('id');

        // Fetch all forms for these teachers in this term
        $formsQuery = \App\Models\Educational\Evaluation\EvaluationForm::with(['generation', 'studyShift', 'majorDegreeLevel.major.department', 'teachers' => function($q) use ($allTeacherIds) {
            $q->whereIn('teacher_id', $allTeacherIds);
        }])->whereHas('teachers', function($q) use ($allTeacherIds) {
            $q->whereIn('teacher_id', $allTeacherIds);
        });
        if ($academicYearId) $formsQuery->where('academic_year_id', $academicYearId);
        if ($semesterId) $formsQuery->where('semester_id', $semesterId);
        $forms = $formsQuery->get();

        $rankedTeachers = collect();

        foreach ($allTeacherIds as $tId) {
            $t = $teachers->get($tId);
            if (!$t) continue;

            $sStat = $studentStats->get($tId);
            $mStat = $managementStats->get($tId);

            $studentAvg = $sStat ? (float)$sStat->student_avg : 0;
            $studentResponses = $sStat ? (int)$sStat->student_response_count : 0;
            $managementAvg = $mStat ? (float)$mStat->management_avg : 0;

            if ($studentAvg > 0 && $managementAvg > 0) {
                $avg = ($studentAvg * 3 + $managementAvg * 5) / 8;
            } elseif ($studentAvg > 0) {
                $avg = $studentAvg;
            } elseif ($managementAvg > 0) {
                $avg = $managementAvg;
            } else {
                $avg = 0;
            }
            
            $avg = round($avg, 2);

            $teacherForms = $forms->filter(function($f) use ($tId) {
                return $f->teachers->contains('id', $tId);
            });

            $subjects = [];
            $generations = [];
            $yearLevels = [];
            $studyShifts = [];
            $studentLimit = 0;

            foreach ($teacherForms as $f) {
                $pivot = $f->teachers->where('id', $tId)->first()->pivot;
                if ($pivot && $pivot->subject_id) {
                    $subj = \App\Models\Educational\Structure\Subject::find($pivot->subject_id);
                    if ($subj) $subjects[] = $subj->name;
                }
                if ($f->generation) $generations[] = $f->generation->name;
                if ($f->year_level) $yearLevels[] = $f->year_level;
                if ($f->studyShift) $studyShifts[] = $f->studyShift->name;
                
                $studentLimit += $f->response_limit;
            }

            $rankedTeachers->push([
                'id' => $tId,
                'teacher_id' => $tId,
                'form_id' => null,
                'name' => $t->userInformation->full_name ?? $t->code,
                'avatar' => $t->userInformation->avatar ? asset('storage/' . $t->userInformation->avatar) : null,
                'code' => $t->code,
                'subject' => count($subjects) ? implode(', ', array_unique($subjects)) : 'N/A',
                'generation' => count($generations) ? implode(', ', array_unique($generations)) : 'N/A',
                'year_level' => count($yearLevels) ? implode(', ', array_unique($yearLevels)) : 'N/A',
                'study_shift' => count($studyShifts) ? implode(', ', array_unique($studyShifts)) : 'N/A',
                'student_response_count' => $studentResponses,
                'student_limit' => $studentLimit,
                'student_avg' => round($studentAvg, 2),
                'management_avg' => round($managementAvg, 2),
                'avg_score' => (float)$avg,
                'grade' => \App\Models\Educational\Evaluation\EvaluationScore::getScoreteacher($avg),
                'grade_color' => $this->getGradeColor($avg),
            ]);
        }

        $rankedTeachers = $rankedTeachers->sortByDesc('avg_score')->values();

        // Assign rank properly based on sorted position and identical averages
        $currentRank = 1;
        $currentScore = -1;
        $tieCount = 0;
        
        $rankedTeachers = $rankedTeachers->map(function($item, $index) use (&$currentRank, &$currentScore, &$tieCount) {
            if ($item['avg_score'] != $currentScore) {
                $currentRank += $tieCount;
                $tieCount = 1;
                $currentScore = $item['avg_score'];
                // Special case for first item
                if ($index === 0) {
                    $currentRank = 1;
                }
            } else {
                $tieCount++;
            }
            $item['rank'] = $currentRank;
            return $item;
        });

        return $rankedTeachers;
    }

    public function teacherRanking(Request $request)
    {
        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;
        $facultyId = $this->getAuthorizedFacultyId($request->faculty_id);

        $getRankedTeachers = function() use ($academicYearId, $semesterId, $facultyId) {
            return $this->getComputedTeacherRankings($academicYearId, $semesterId, $facultyId);
        };

        $academicYears = AcademicYear::getCachedList();
        $semesters = $academicYearId ? Semester::getCachedList($academicYearId) : [];
        $faculties = Faculty::getCachedList();

        return Inertia::render('Educational/Evaluation/Reports/TeacherRanking', [
            'rankedTeachers' => Inertia::defer($getRankedTeachers),
            'academicYears' => $academicYears,
            'semesters' => $semesters,
            'faculties' => $faculties,
            'filters' => $request->only(['academic_year_id', 'semester_id', 'faculty_id']),
        ]);
    }

    public function teacherAnalysis(Request $request, Teacher $teacher)
    {
        $teacher->load(['userInformation']);
        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;

        // Get evaluations for this teacher
        $evaluationsQuery = Evaluation::where('teacher_id', $teacher->id)
            ->with(['scores.criteria', 'form.academicYear', 'form.semester', 'form.majorDegreeLevel.major', 'form.teachers', 'form.studyShift']);

        if ($academicYearId) {
            $evaluationsQuery->whereHas('form', fn($q) => $q->where('academic_year_id', $academicYearId));
        }
        if ($semesterId) {
            $evaluationsQuery->whereHas('form', fn($q) => $q->where('semester_id', $semesterId));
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
                DB::raw('AVG(evaluation_scores.score) as avg_score'),
                DB::raw('COUNT(evaluation_scores.id) as response_count')
            );

        if ($academicYearId) {
            $criteriaStats->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $criteriaStats->where('evaluation_forms.semester_id', $semesterId);
        }

        $criteriaBreakdown = $criteriaStats->groupBy('evaluation_criteria.id', 'evaluation_criteria.question', 'evaluation_criteria.code')
            ->orderBy('avg_score', 'desc')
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
                DB::raw('COUNT(DISTINCT evaluations.id) as response_count')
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
            ->join('evaluation_form_teachers', function($join) {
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

        $scoreSummary = [
            'student_avg' => round($studentAvg, 2),
            'management_avg' => round($managementAvg, 2),
            'combined_avg' => $combinedAvg,
            'student_response_count' => $scoreRow ? (int) $scoreRow->student_response_count : 0,
            'management_response_count' => $scoreRow ? (int) $scoreRow->management_response_count : 0,
            'grade' => \App\Models\Educational\Evaluation\EvaluationScore::getScoreteacher($combinedAvg),
        ];

        // Academic filters
        $academicYears = AcademicYear::getCachedList();
        $semesters = $academicYearId ? Semester::getCachedList($academicYearId) : [];

        return Inertia::render('Educational/Evaluation/Reports/TeacherAnalysis', [
            'teacher' => [
                'id' => $teacher->id,
                'name' => $teacher->userInformation->full_name ?? $teacher->code,
                'avatar' => $teacher->userInformation->avatar ? asset('storage/' . $teacher->userInformation->avatar) : null,
                'code' => $teacher->code,
            ],
            'evaluations' => $evaluations,
            'criteriaBreakdown' => $criteriaBreakdown,
            'classBreakdown' => $classBreakdown,
            'subjectBreakdown' => $subjectBreakdown,
            'scoreSummary' => $scoreSummary,
            'academicYears' => $academicYears,
            'semesters' => $semesters,
            'filters' => $request->only(['academic_year_id', 'semester_id']),
        ]);
    }

    public function export(Request $request)
    {
        $format = $request->format ?? 'xlsx';
        $filename = 'teacher_performance_report_' . date('Y-m-d_His');

        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;
        $facultyId = $this->getAuthorizedFacultyId($request->faculty_id);

        // Replicate logic from index to get the same data
        $teachersQuery = Teacher::with(['userInformation']);
        if ($facultyId) {
            $teachersQuery->where('faculty_id', $facultyId);
        }

        $statsQuery = Evaluation::join('evaluation_scores', 'evaluations.id', '=', 'evaluation_scores.evaluation_id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->select(
                'evaluations.teacher_id',
                DB::raw('COUNT(DISTINCT evaluations.id) as response_count'),
                DB::raw('SUM(evaluation_scores.score) as total_score'),
                DB::raw('AVG(evaluation_scores.score) as avg_score')
            );

        if ($academicYearId) {
            $statsQuery->where('evaluation_forms.academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $statsQuery->where('evaluation_forms.semester_id', $semesterId);
        }
        if ($facultyId) {
            $statsQuery->whereHas('form.majorDegreeLevel.major.department', function($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId);
            });
        }

        $stats = $statsQuery->groupBy('evaluations.teacher_id')->get()->keyBy('teacher_id');

        $teacherData = $teachersQuery->get()->map(function($teacher) use ($stats) {
            $s = $stats->get($teacher->id);
            $avg = $s ? round($s->avg_score, 2) : 0;
            return [
                'id' => $teacher->id,
                'code' => $teacher->code,
                'name' => $teacher->userInformation->full_name ?? $teacher->code,
                'gender' => $teacher->userInformation->gender ?? 'N/A',
                'response_count' => $s ? (int)$s->response_count : 0,
                'total_score' => $s ? (float)$s->total_score : 0,
                'avg_score' => (float)$avg,
                'grade' => $this->calculateGrade($avg),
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

        // For Excel/CSV, we can use a simpler export or create a dedicated class
        // For now, let's assume we have or will create TeacherPerformanceExport
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\TeacherPerformanceExport($teacherData), 
            $filename . '.' . $format,
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function exportRanking(Request $request)
    {
        $format = $request->format ?? 'xlsx';
        $filename = 'teacher_rankings_' . date('Y-m-d_His');

        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;
        $facultyId = $this->getAuthorizedFacultyId($request->faculty_id);

        $rankedTeachers = $this->getComputedTeacherRankings($academicYearId, $semesterId, $facultyId);

        if ($format === 'pdf') {
            $html = view('Educational.pdf.evaluation.rankings_report', [
                'teachers' => $rankedTeachers,
                'academicYear' => $academicYearId ? AcademicYear::find($academicYearId)->name : 'All',
                'semester' => $semesterId ? Semester::find($semesterId)->name : 'All',
                'faculty' => $facultyId ? Faculty::find($facultyId)->name : 'All Faculties',
                'exportedBy' => auth()->user()->email ?? 'System',
                'date' => now()->format('d/m/Y'),
            ])->render();

            $mpdf = PdfService::createMpdf(['format' => 'A4-L']);
            $mpdf->SetTitle('ចំណាត់ថ្នាក់គ្រូបង្រៀន');
            $mpdf->WriteHTML($html);
            return $mpdf->Output($filename . '.pdf', 'I');
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\TeacherRankingExport($rankedTeachers), 
            $filename . '.' . $format,
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function exportComparison(Request $request)
    {
        $format = $request->format ?? 'xlsx';
        $filename = 'faculty_comparison_' . date('Y-m-d_His');

        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;

        $facultyStats = DB::table('evaluation_scores')
            ->join('evaluations', 'evaluation_scores.evaluation_id', '=', 'evaluations.id')
            ->join('evaluation_forms', 'evaluations.form_id', '=', 'evaluation_forms.id')
            ->join('major_degree_levels', 'evaluation_forms.major_degree_level_id', '=', 'major_degree_levels.id')
            ->join('majors', 'major_degree_levels.major_id', '=', 'majors.id')
            ->join('departments', 'majors.department_id', '=', 'departments.id')
            ->join('faculties', 'departments.faculty_id', '=', 'faculties.id')
            ->select(
                'faculties.name',
                DB::raw('AVG(evaluation_scores.score) as avg_score'),
                DB::raw('COUNT(DISTINCT evaluations.id) as response_count'),
                DB::raw('SUM(evaluation_scores.score) as total_points')
            );

        if ($academicYearId) $facultyStats->where('evaluation_forms.academic_year_id', $academicYearId);
        if ($semesterId) $facultyStats->where('evaluation_forms.semester_id', $semesterId);

        $results = $facultyStats->groupBy('faculties.id', 'faculties.name')
            ->orderBy('avg_score', 'desc')
            ->get();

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
            return $mpdf->Output($filename . '.pdf', 'I');
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\TeacherPerformanceExport($results->map(fn($r) => [
                'id' => '-', 
                'code' => '-', 
                'name' => $r->name, 
                'gender' => '-', 
                'response_count' => $r->response_count, 
                'total_score' => $r->total_points, 
                'avg_score' => $r->avg_score, 
                'grade' => $this->calculateGrade($r->avg_score)
            ])), 
            $filename . '.' . $format,
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX
        );
    }

    private function getAuthorizedFacultyId($requestedFacultyId)
    {
        $user = auth()->user();

        // Admin and users with bypass permission can see everything
        if ($user->can('evaluations.evaluations.bypass_faculty_filter')) {
            return $requestedFacultyId;
        }

        // Teachers are restricted to their own faculty
        $teacher = $user->teacher;
        if ($teacher && $teacher->faculty_id) {
            return $teacher->faculty_id;
        }

        // Default to requested if no specific restriction found
        return $requestedFacultyId;
    }

    private function calculateGrade($avg)
    {
        if ($avg <= 0) return 'No Data';
        if ($avg >= 4.5) return 'Excellent (A)';
        if ($avg >= 4.0) return 'Very Good (B)';
        if ($avg >= 3.0) return 'Good (C)';
        if ($avg >= 2.0) return 'Fair (D)';
        return 'Poor (E/F)';
    }

    private function getGradeColor($avg)
    {
        if ($avg <= 0) return 'default';
        if ($avg >= 4.5) return 'success';
        if ($avg >= 4.0) return 'processing';
        if ($avg >= 3.0) return 'warning';
        return 'error';
    }
}
