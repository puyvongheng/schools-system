<?php

namespace App\Http\Controllers\Educational\Score;
use App\Http\Controllers\Controller;
use App\Models\Educational\Score\{Score, ScoreType, ScoreGradeSetting, ScoreSummary};
use App\Models\Educational\Structure\{Major, Subject, MajorDegreeLevel};
use App\Models\Educational\Calendar\{AcademicYear, Semester};
use App\Models\Educational\Timetable\{Timetable, StudyShift};
use App\Models\Educational\Curriculum\{Curriculum, CurriculumSubject};

use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB};
use App\Services\PdfService;
use Inertia\Inertia;

class MajorTotalScoreController extends Controller
{
    /**
     * Resolve grade info from ScoreGradeSetting for a given avg score and academic year.
     */
    private function resolveGrade(float $avg, int $academicYearId, array $gradeSettings): array
    {
        foreach ($gradeSettings as $gs) {
            if (
                $gs->academic_year_id == $academicYearId
                && $avg >= (float) $gs->min_score
                && $avg <= (float) $gs->max_score
            ) {
                return [
                    'gpa' => (float) $gs->grade_point,
                    'grade' => $gs->grade,
                    'description' => $gs->description,
                    'is_passing' => (bool) $gs->is_passing,
                ];
            }
        }
        return ['gpa' => 0.0, 'grade' => 'F', 'description' => 'ធ្លាក់', 'is_passing' => false];
    }

    /**
     * Annual score summary (no semester filter — all semesters of the year).
     */

    /**
     * All Years Index (Multi-year comparison Year 1-4)
     */
    public function allYearsIndex(Request $request)
    {
        $filters = $request->all();
        $academicYears = AcademicYear::orderBy('name', 'desc')->get(['id', 'name']);

        $dropdowns = [
            'academicYears' => $academicYears,
            'generations' => $academicYears,
            'majors' => MajorDegreeLevel::getDropdownForUser(),
        ];

        $students = [];
        if ($request->major_degree_level_id) {
            $gradeSettings = ScoreGradeSetting::orderByDesc('min_score')->get()->all();

            // 1. Find students meeting the criteria in ANY year
            $targetStudentIds = DB::table('student_enrollments as se')
                ->join('curriculums as c', 'c.id', '=', 'se.curriculum_id')
                ->where('c.major_degree_level_id', $request->major_degree_level_id)
                ->when($request->generation_id, fn($q, $v) => $q->where('c.generation_id', $v))
                ->pluck('se.student_id')
                ->unique();

            // 2. Get ALL history for these students
            $allEnrollments = DB::table('student_enrollments as se')
                ->join('students as s', 's.id', '=', 'se.student_id')
                ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
                ->join('curriculums as c', 'c.id', '=', 'se.curriculum_id')
                ->whereIn('s.id', $targetStudentIds)
                ->select([
                    'se.id as enrollment_id',
                    's.id as student_id',
                    's.code',
                    'ui.latin_first_name',
                    'ui.latin_last_name',
                    'ui.first_name',
                    'ui.last_name',
                    'ui.avatar',
                    'ui.gender',
                    'ui.dob',
                    'c.year_level',
                    'c.academic_year_id'
                ])
                ->get();

            $enrollmentIds = $allEnrollments->pluck('enrollment_id');
            $allScores = Score::whereIn('student_enrollment_id', $enrollmentIds)->get()->groupBy('student_enrollment_id');
            $scoreTypes = ScoreType::all()->keyBy('id');

            $studentsData = $allEnrollments->groupBy('student_id')->map(function ($enrols, $sid) use ($allScores, $scoreTypes, $gradeSettings) {
                $first = $enrols->first();
                $row = [
                    'student_id' => $sid,
                    'code' => $first->code,
                    'khmer_name' => "{$first->last_name} {$first->first_name}",
                    'latin_name' => "{$first->latin_last_name} {$first->latin_first_name}",
                    'avatar' => $first->avatar,
                    'gender' => $first->gender,
                    'dob' => $first->dob,
                ];

                $finalGrandTotal = 0;
                $activeYears = 0;

                for ($y = 1; $y <= 4; $y++) {
                    // Try different formats of year_level (just "3", "Year 3", etc.)
                    $yearEnrol = $enrols->filter(fn($e) => str_contains($e->year_level, (string) $y))->first();
                    if ($yearEnrol) {
                        $stScores = $allScores->get($yearEnrol->enrollment_id, collect());
                        $subjectIds = $stScores->pluck('subject_id')->unique();
                        $yearTotal = 0;
                        if ($subjectIds->isNotEmpty()) {
                            foreach ($subjectIds as $subId) {
                                $subScores = $stScores->where('subject_id', $subId);
                                $subTotal = 0;
                                foreach ($subScores as $sc) {
                                    $subTotal += $sc->score;
                                }
                                $yearTotal += $subTotal;
                            }
                            $avg = round($yearTotal / $subjectIds->count(), 2);
                            $gradeInfo = $this->resolveGrade($avg, (int) $yearEnrol->academic_year_id, $gradeSettings);
                            $row["year_{$y}"] = $avg;
                            $row["year_{$y}_grade"] = $gradeInfo['grade'];
                            $row["year_{$y}_ay_id"] = $yearEnrol->academic_year_id;
                            $finalGrandTotal += $avg;
                            $activeYears++;
                        } else {
                            $row["year_{$y}"] = null;
                            $row["year_{$y}_grade"] = null;
                            $row["year_{$y}_ay_id"] = null;
                        }
                    } else {
                        $row["year_{$y}"] = null;
                        $row["year_{$y}_grade"] = null;
                    }
                }

                $row['total_avg'] = $activeYears > 0 ? round($finalGrandTotal / $activeYears, 2) : 0;
                if ($activeYears > 0) {
                    $latestEnrol = $enrols->sortByDesc('year_level')->first();
                    $finalGradeInfo = $this->resolveGrade($row['total_avg'], (int) $latestEnrol->academic_year_id, $gradeSettings);
                    $row['final_grade'] = $finalGradeInfo['grade'];
                    $row['is_passing'] = $finalGradeInfo['is_passing'];
                } else {
                    $row['final_grade'] = '—';
                    $row['is_passing'] = false;
                }

                return $row;
            })->sortByDesc('total_avg')->values();

            $rank = 0;
            $last = null;
            $students = $studentsData->map(function ($row, $i) use (&$rank, &$last) {
                if ($row['total_avg'] !== $last)
                    $rank = $i + 1;
                $row['rank'] = $rank;
                $last = $row['total_avg'];
                return $row;
            });
        }

        return Inertia::render('Educational/Score/MajorTotal/AllYearsIndex', [
            'data' => $students,
            'dropdowns' => $dropdowns,
            'filters' => $filters,
            'grade_settings' => ScoreGradeSetting::orderByDesc('min_score')->get(),
        ]);
    }

    public function yearlyIndex(Request $request)
    {
        $filters = $request->all();
        $academicYears = AcademicYear::orderBy('name', 'desc')->get(['id', 'name', 'generations']);

        $dropdowns = [
            'academicYears' => $academicYears,
            'semesters' => $request->academic_year_id ? Semester::where('academic_year_id', $request->academic_year_id)->get(['id', 'name']) : collect(),
            'generations' => $academicYears,
            'majors' => MajorDegreeLevel::getDropdownForUser(),
        ];

        $students = [];
        $subjects = [];

        if ($request->academic_year_id && $request->major_degree_level_id) {
            $gradeSettings = ScoreGradeSetting::orderByDesc('min_score')->get()->all();
            $semesterIds = Semester::where('academic_year_id', $request->academic_year_id)->pluck('id');

            $enrollmentIds = DB::table('student_enrollments')
                ->join('curriculums', 'curriculums.id', '=', 'student_enrollments.curriculum_id')
                ->where('curriculums.academic_year_id', $request->academic_year_id)
                ->where('curriculums.major_degree_level_id', $request->major_degree_level_id)
                ->when($request->generation_id, fn($q, $v) => $q->where('curriculums.generation_id', $v))
                ->when($request->semester_id, fn($q, $v) => $q->where('curriculums.semester_id', $v))
                ->when($request->year_level, fn($q, $v) => $q->where('curriculums.year_level', $v))
                ->when($request->shift_id, fn($q, $v) => $q->where('curriculums.shift_id', $v))
                ->pluck('student_enrollments.id');

            // Get subjects from Curriculum system
            $curriculumIds = Curriculum::where('academic_year_id', $request->academic_year_id)
                ->where('major_degree_level_id', $request->major_degree_level_id)
                ->when($request->generation_id, fn($q, $v) => $q->where('generation_id', $v))
                ->when($request->semester_id, fn($q, $v) => $q->where('semester_id', $v))
                ->when($request->year_level, fn($q, $v) => $q->where('year_level', $v))
                ->when($request->shift_id, fn($q, $v) => $q->where('shift_id', $v))
                ->pluck('id');

            $subjects = CurriculumSubject::whereIn('curriculum_id', $curriculumIds)
                ->with('subject')
                ->get()
                ->map(fn($cs) => (object) [
                    'id' => $cs->subject_id,
                    'name' => $cs->subject->name ?? 'Unknown'
                ])
                ->unique('id')
                ->values();

            if ($subjects->isEmpty()) {
                $subjects = DB::table('timetables as t')
                    ->join('subjects as sub', 'sub.id', '=', 't.subject_id')
                    ->where('t.academic_year_id', $request->academic_year_id)
                    ->whereIn('t.semester_id', $semesterIds)
                    ->where('t.major_degree_level_id', $request->major_degree_level_id)
                    ->when($request->year_level, fn($q, $v) => $q->where('t.year_level', $v))
                    ->when($request->shift_id, fn($q, $v) => $q->where('t.shift_id', $v))
                    ->select(['sub.id', 'sub.name'])
                    ->distinct()
                    ->get();
            }
            // ── Group subjects by Curriculum for grouped table head ──
            $subjects_by_semester = [];
            $curriculums = Curriculum::where('academic_year_id', $request->academic_year_id)
                ->where('major_degree_level_id', $request->major_degree_level_id)
                ->when($request->generation_id, fn($q, $v) => $q->where('generation_id', $v))
                ->when($request->semester_id, fn($q, $v) => $q->where('semester_id', $v))
                ->when($request->year_level, fn($q, $lvl) => $q->where('year_level', $lvl))
                ->when($request->shift_id, fn($q, $v) => $q->where('shift_id', $v))
                ->with(['subjects', 'semester'])
                ->orderBy('semester_id')
                ->get();

            foreach ($curriculums as $cur) {
                if ($cur->subjects->isNotEmpty()) {
                    $semesterName = "Year {$cur->year_level} - " . ($cur->semester->name ?? '');
                    $subjects_by_semester[] = [
                        'semester_id' => $cur->semester_id,
                        'curriculum_id' => $cur->id,
                        'semester_name' => $semesterName,
                        'subjects' => $cur->subjects
                    ];
                }
            }

            if (empty($subjects_by_semester) && $subjects->isNotEmpty()) {
                $subjects_by_semester[] = [
                    'semester_name' => 'All Subjects',
                    'subjects' => $subjects
                ];
            }


            $enrollments = DB::table('student_enrollments as se')
                ->join('students as s', 's.id', '=', 'se.student_id')
                ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
                ->join('curriculums as c', 'c.id', '=', 'se.curriculum_id')
                ->where('c.academic_year_id', $request->academic_year_id)
                ->where('c.major_degree_level_id', $request->major_degree_level_id)
                ->when($request->generation_id, fn($q, $v) => $q->where('c.generation_id', $v))
                ->when($request->semester_id, fn($q, $v) => $q->where('c.semester_id', $v))
                ->when($request->year_level, fn($q, $v) => $q->where('c.year_level', $v))
                ->when($request->shift_id, fn($q, $v) => $q->where('c.shift_id', $v))
                ->when($request->search, function ($q, $search) {
                    $q->where(
                        fn($sub) => $sub->where('s.code', 'like', "%{$search}%")
                            ->orWhere('ui.latin_first_name', 'like', "%{$search}%")
                            ->orWhere('ui.latin_last_name', 'like', "%{$search}%")
                            ->orWhere('ui.first_name', 'like', "%{$search}%")
                            ->orWhere('ui.last_name', 'like', "%{$search}%")
                    );
                })
                ->select([
                    'se.id as enrollment_id',
                    's.id as student_id',
                    's.code',
                    'ui.latin_first_name',
                    'ui.latin_last_name',
                    'ui.first_name',
                    'ui.last_name',
                    'ui.avatar',
                    'ui.gender',
                    'ui.dob'
                ])
                ->get()->unique('student_id')->values();

            if ($enrollments->isNotEmpty()) {
                $scores = Score::join('student_enrollments as se', 'se.id', '=', 'scores.student_enrollment_id')
                    ->whereIn('se.student_id', $enrollments->pluck('student_id'))
                    ->whereIn('scores.semester_id', $semesterIds)
                    ->select('scores.*', 'se.student_id')
                    ->get()
                    ->groupBy('student_id');
                $scoreTypes = ScoreType::all()->keyBy('id');

                $students = $enrollments->map(function ($e) use ($scores, $scoreTypes, $subjects, $gradeSettings, $request, $subjects_by_semester) {
                    $stScores = $scores->get($e->student_id, collect());
                    $row = [
                        'enrollment_id' => $e->enrollment_id,
                        'student_id' => $e->student_id,
                        'code' => $e->code,
                        'khmer_name' => "{$e->last_name} {$e->first_name}",
                        'latin_name' => "{$e->latin_last_name} {$e->latin_first_name}",
                        'avatar' => $e->avatar,
                        'gender' => $e->gender,
                        'dob' => $e->dob,
                    ];
                    $grandTotal = 0;
                    $calcSubjectsCount = 0;

                    foreach ($subjects_by_semester as $semGroup) {
                        $semTotal = 0;
                        $semSubCount = 0;
                        foreach ($semGroup['subjects'] as $sub) {
                            $subTotal = 0;
                            // 🔥 CRITICAL: Filter scores by both Subject AND Semester
                            $subjectSemesterScores = $stScores->where('subject_id', $sub->id)
                                ->where('semester_id', $semGroup['semester_id']);

                            foreach ($subjectSemesterScores as $sc) {
                                $subTotal += $sc->score;
                            }
                            $row["sub_{$sub->id}"] = round($subTotal, 2);
                            $semTotal += $subTotal;
                            $semSubCount++;
                            $calcSubjectsCount++;
                        }
                        $row["sem_avg_{$semGroup['semester_id']}"] = $semSubCount > 0 ? round($semTotal / $semSubCount, 2) : 0;
                        $grandTotal += $semTotal;
                    }

                    $avg = $calcSubjectsCount > 0 ? round($grandTotal / $calcSubjectsCount, 2) : 0;
                    $gradeInfo = $this->resolveGrade($avg, (int) $request->academic_year_id, $gradeSettings);
                    $row['total'] = round($grandTotal, 2);
                    $row['avg'] = $avg;
                    $row['gpa'] = $gradeInfo['gpa'];
                    $row['grade'] = $gradeInfo['grade'];
                    $row['description'] = $gradeInfo['description'];
                    $row['is_passing'] = $gradeInfo['is_passing'];
                    return $row;
                })->sortByDesc('total')->values();

                $rank = 0;
                $last = null;
                $students = $students->map(function ($row, $i) use (&$rank, &$last) {
                    if ($row['total'] !== $last)
                        $rank = $i + 1;
                    $row['rank'] = $rank;
                    $last = $row['total'];
                    return $row;
                });
            }
        }

        return Inertia::render('Educational/Score/MajorTotal/YearlyIndex', [
            'data' => $students,
            'subjects' => $subjects,
            'subjects_by_semester' => $subjects_by_semester ?? [],
            'dropdowns' => $dropdowns,
            'filters' => $filters,
            'grade_settings' => ScoreGradeSetting::where('academic_year_id', $filters['academic_year_id'] ?? null)
                ->orderByDesc('min_score')
                ->get(),
        ]);
    }

    public function yearlyAllIndex(Request $request)
    {
        $filters = $request->all();
        $academicYears = AcademicYear::orderBy('name', 'desc')->get(['id', 'name', 'generations']);

        $dropdowns = [
            'academicYears' => $academicYears,
            'semesters' => $request->academic_year_id ? Semester::where('academic_year_id', $request->academic_year_id)->get(['id', 'name']) : collect(),
            'generations' => $academicYears,
            'majors' => MajorDegreeLevel::getDropdownForUser(),
        ];

        $students = [];
        $subjects_by_semester = [];

        if ($request->academic_year_id && $request->major_degree_level_id) {
            $gradeSettings = ScoreGradeSetting::orderByDesc('min_score')->get()->all();
            $semesterIds = Semester::where('academic_year_id', $request->academic_year_id)->pluck('id');

            $curriculums = Curriculum::where('academic_year_id', $request->academic_year_id)
                ->where('major_degree_level_id', $request->major_degree_level_id)
                ->when($request->generation_id, fn($q, $v) => $q->where('generation_id', $v))
                ->when($request->year_level, fn($q, $lvl) => $q->where('year_level', $lvl))
                ->when($request->shift_id, fn($q, $v) => $q->where('shift_id', $v))
                ->with(['subjects', 'semester'])
                ->orderBy('semester_id')
                ->get();

            foreach ($curriculums as $cur) {
                if ($cur->subjects->isNotEmpty()) {
                    $semesterName = "Year {$cur->year_level} - " . ($cur->semester->name ?? '');
                    $subjects_by_semester[] = [
                        'semester_id' => $cur->semester_id,
                        'curriculum_id' => $cur->id,
                        'semester_name' => $semesterName,
                        'subjects' => $cur->subjects
                    ];
                }
            }

            $enrollments = DB::table('student_enrollments as se')
                ->join('students as s', 's.id', '=', 'se.student_id')
                ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
                ->join('curriculums as c', 'c.id', '=', 'se.curriculum_id')
                ->where('c.academic_year_id', $request->academic_year_id)
                ->where('c.major_degree_level_id', $request->major_degree_level_id)
                ->when($request->generation_id, fn($q, $v) => $q->where('c.generation_id', $v))
                ->when($request->year_level, fn($q, $v) => $q->where('c.year_level', $v))
                ->when($request->shift_id, fn($q, $v) => $q->where('c.shift_id', $v))
                ->select([
                    'se.id as enrollment_id',
                    's.id as student_id',
                    's.code',
                    'ui.latin_first_name',
                    'ui.latin_last_name',
                    'ui.first_name',
                    'ui.last_name',
                    'ui.avatar',
                    'ui.gender',
                    'ui.dob'
                ])
                ->get()->unique('student_id')->values();

            if ($enrollments->isNotEmpty()) {
                $scores = Score::join('student_enrollments as se', 'se.id', '=', 'scores.student_enrollment_id')
                    ->whereIn('se.student_id', $enrollments->pluck('student_id'))
                    ->whereIn('scores.semester_id', $semesterIds)
                    ->select('scores.*', 'se.student_id')
                    ->get()
                    ->groupBy('student_id');

                $students = $enrollments->map(function ($e) use ($scores, $subjects_by_semester, $gradeSettings, $request) {
                    $stScores = $scores->get($e->student_id, collect());
                    $row = [
                        'student_id' => $e->student_id,
                        'code' => $e->code,
                        'khmer_name' => "{$e->last_name} {$e->first_name}",
                        'latin_name' => "{$e->latin_last_name} {$e->latin_first_name}",
                        'avatar' => $e->avatar,
                        'gender' => $e->gender,
                        'dob' => $e->dob,
                    ];

                    $grandTotal = 0;
                    $calcSubjectsCount = 0;

                    foreach ($subjects_by_semester as $semGroup) {
                        $semTotal = 0;
                        $semSubCount = 0;
                        foreach ($semGroup['subjects'] as $sub) {
                            $subjectScores = $stScores->where('subject_id', $sub->id)
                                ->where('semester_id', $semGroup['semester_id']);

                            // Group by attempt and sum all category scores (Attendance, Midterm, Final, etc.)
                            $attempts = $subjectScores->groupBy('retake_attempt')->map(function ($items) {
                                return $items->sum('score');
                            });

                            $retakeLimit = (int) ($request->retake_limit ?? 0);
                            if ($retakeLimit > 0) {
                                // Only keep attempts up to the specified limit
                                $attempts = $attempts->filter(fn($score, $attempt) => $attempt <= $retakeLimit);
                            }

                            $maxAttempt = $attempts->keys()->max() ?: 1;
                            $finalScore = $attempts->get($maxAttempt, 0);
                            $retakeInfo = $maxAttempt > 1 ? ($maxAttempt - 1) : null;

                            $row["sub_{$sub->id}"] = round($finalScore, 2);
                            $row["sub_{$sub->id}_retake"] = $retakeInfo;

                            $semTotal += $finalScore;
                            $semSubCount++;
                            $calcSubjectsCount++;
                        }
                        $row["sem_avg_{$semGroup['semester_id']}"] = $semSubCount > 0 ? round($semTotal / $semSubCount, 2) : 0;
                        $grandTotal += $semTotal;
                    }

                    $avg = $calcSubjectsCount > 0 ? round($grandTotal / $calcSubjectsCount, 2) : 0;
                    $gradeInfo = $this->resolveGrade($avg, (int) $request->academic_year_id, $gradeSettings);
                    $row['total'] = round($grandTotal, 2);
                    $row['avg'] = $avg;
                    $row['gpa'] = $gradeInfo['gpa'];
                    $row['grade'] = $gradeInfo['grade'];
                    $row['description'] = $gradeInfo['description'];
                    $row['is_passing'] = $gradeInfo['is_passing'];
                    return $row;
                })->sortByDesc('total')->values();

                $rank = 0;
                $last = null;
                $students = $students->map(function ($row, $i) use (&$rank, &$last) {
                    if ($row['total'] !== $last)
                        $rank = $i + 1;
                    $row['rank'] = $rank;
                    $last = $row['total'];
                    return $row;
                });
            }
        }

        return Inertia::render('Educational/Score/MajorTotal/YearlyAllIndex', [
            'data' => $students,
            'subjects_by_semester' => $subjects_by_semester ?? [],
            'dropdowns' => $dropdowns,
            'filters' => $filters,
            'grade_settings' => ScoreGradeSetting::where('academic_year_id', $filters['academic_year_id'] ?? null)
                ->orderByDesc('min_score')
                ->get(),
        ]);
    }

    public function byClassPdf(Request $request)
    {
        $classes = $this->getClassData($request);
        
        // Group by Major Name for categorized pages
        $groupedClasses = $classes->groupBy('major_name');

        $ay = AcademicYear::find($request->academic_year_id);
        $sem = Semester::find($request->semester_id);
        $mdl = MajorDegreeLevel::with(['major', 'degreeLevel'])->find($request->major_degree_level_id);

        $filters = [
            'academic_year' => $ay?->name ?? 'All',
            'semester' => $sem?->name ?? 'All',
            'major' => $mdl ? (($mdl->major->name ?? '') . ' (' . ($mdl->degreeLevel->name ?? '') . ')') : 'All',
        ];

        $html = view('Educational.pdf.Score.MajorTotal.by_class_pdf', [
            'groupedClasses' => $groupedClasses,
            'filters' => $filters,
            'title' => 'Detailed Class Performance Report',
            'date' => now()->format('d/m/Y')
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-L',
            'margin_top' => 15,
            'margin_bottom' => 15,
        ]);

        $mpdf->WriteHTML($html);
        return $mpdf->Output('class_summary_' . now()->format('YmdHis') . '.pdf', 'I');
    }

    private function getClassData(Request $request) {
        $curriculums = Curriculum::with([
            'academicYear', 'semester', 'generation', 'majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'studyShift', 'subjects'
        ])
        ->when($request->academic_year_id, fn($q, $v) => $q->where('academic_year_id', $v))
        ->when($request->semester_id, fn($q, $v) => $q->where('semester_id', $v))
        ->when($request->major_degree_level_id, fn($q, $v) => $q->where('major_degree_level_id', $v))
        ->get();

        $gradeSettings = ScoreGradeSetting::orderByDesc('min_score')->get();

        return $curriculums->map(function($cur) use ($gradeSettings) {
            $enrollments = DB::table('student_enrollments')->where('curriculum_id', $cur->id)->pluck('id');
            $studentCount = $enrollments->count();
            if ($studentCount === 0) return null;

            $subjectsCount = $cur->subjects->count();
            
            // Get detailed student data
            $studentDataRaw = DB::table('student_enrollments as se')
                ->join('students as s', 's.id', '=', 'se.student_id')
                ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
                ->where('se.curriculum_id', $cur->id)
                ->select(['se.id as enrollment_id', 's.code', 'ui.first_name', 'ui.last_name', 'ui.latin_first_name', 'ui.latin_last_name', 'ui.gender'])
                ->get();
            
            $allScores = Score::whereIn('student_enrollment_id', $enrollments)
                ->where('semester_id', $cur->semester_id)
                ->get()
                ->groupBy('student_enrollment_id');

            $students = $studentDataRaw->map(function($st) use ($allScores, $cur, $subjectsCount, $gradeSettings) {
                $stScores = $allScores->get($st->enrollment_id, collect());
                $total = 0;
                $subjectDetails = [];

                foreach($cur->subjects as $sub) {
                    $scoreVal = $stScores->where('subject_id', $sub->id)->sum('score');
                    $total += $scoreVal;
                    
                    $grade = 'F';
                    foreach($gradeSettings as $gs) {
                        if ($scoreVal >= $gs->min_score && $scoreVal <= $gs->max_score) {
                            $grade = $gs->grade;
                            break;
                        }
                    }
                    $subjectDetails["sub_{$sub->id}"] = ['score' => $scoreVal, 'grade' => $grade];
                }

                $avg = $subjectsCount > 0 ? round($total / $subjectsCount, 2) : 0;
                $finalGrade = 'F';
                foreach($gradeSettings as $gs) {
                    if ($avg >= $gs->min_score && $avg <= $gs->max_score) {
                        $finalGrade = $gs->grade;
                        break;
                    }
                }

                return (object)[
                    'code' => $st->code,
                    'name' => "{$st->last_name} {$st->first_name}",
                    'avg' => $avg,
                    'grade' => $finalGrade,
                    'scores' => $subjectDetails
                ];
            });

            return (object)[
                'major_name' => $cur->majorDegreeLevel->major->name ?? 'Unknown',
                'major_full' => ($cur->majorDegreeLevel->major->name ?? '') . ' (' . ($cur->majorDegreeLevel->degreeLevel->name ?? '') . ')',
                'semester' => $cur->semester->name ?? '-',
                'generation' => $cur->generation->name ?? '-',
                'year_level' => $cur->year_level,
                'shift' => $cur->studyShift->name ?? '-',
                'student_count' => $studentCount,
                'avg_score' => $students->avg('avg'),
                'subjects' => $cur->subjects,
                'students' => $students
            ];
        })->filter()->values();
    }

    public function byClassIndex(Request $request)
    {
        $filters = $request->all();
        $academicYears = AcademicYear::orderBy('name', 'desc')->get(['id', 'name']);
        
        $dropdowns = [
            'academicYears' => $academicYears,
            'semesters' => $request->academic_year_id ? Semester::where('academic_year_id', $request->academic_year_id)->get(['id', 'name']) : collect(),
            'majors' => MajorDegreeLevel::getDropdownForUser(),
        ];

        // 1. Get all curriculums (classes) for the selected academic year/semester
        $curriculums = Curriculum::with([
            'academicYear', 'semester', 'generation', 'majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'studyShift', 'subjects'
        ])
        ->when($request->academic_year_id, fn($q, $v) => $q->where('academic_year_id', $v))
        ->when($request->semester_id, fn($q, $v) => $q->where('semester_id', $v))
        ->when($request->major_degree_level_id, fn($q, $v) => $q->where('major_degree_level_id', $v))
        ->when($request->generation_id, fn($q, $v) => $q->where('generation_id', $v))
        ->when($request->year_level, fn($q, $v) => $q->where('year_level', $v))
        ->when($request->shift_id, fn($q, $v) => $q->where('shift_id', $v))
        ->get();

        $classes = $curriculums->map(function($cur) {
            // Get student enrollments for THIS class
            $enrollments = DB::table('student_enrollments')
                ->where('curriculum_id', $cur->id)
                ->pluck('id');

            $studentCount = $enrollments->count();
            if ($studentCount === 0) return null;

            // Get scores for these enrollments in this semester
            $subjectsCount = $cur->subjects->count();
            
            // Aggregated values
            $avgScore = 0;
            $passingCount = 0;
            $failingCount = 0;

            // Aggregate student details for the detail view
            $studentDetails = [];
            if ($studentCount > 0 && $subjectsCount > 0) {
                // Get student names and scores
                $studentDataRaw = DB::table('student_enrollments as se')
                    ->join('students as s', 's.id', '=', 'se.student_id')
                    ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
                    ->where('se.curriculum_id', $cur->id)
                    ->select([
                        'se.id as enrollment_id',
                        's.code',
                        'ui.first_name',
                        'ui.last_name',
                        'ui.latin_first_name',
                        'ui.latin_last_name',
                        'ui.gender',
                        'ui.avatar'
                    ])
                    ->get();
                
                $studentScoresDetail = Score::whereIn('student_enrollment_id', $enrollments)
                    ->where('semester_id', $cur->semester_id)
                    ->get()
                    ->groupBy('student_enrollment_id');
                
                // Get grade settings for mapping
                $gradeSettings = ScoreGradeSetting::where('academic_year_id', $cur->academic_year_id)->orderByDesc('min_score')->get();

                foreach ($studentDataRaw as $st) {
                    $stScores = $studentScoresDetail->get($st->enrollment_id, collect());
                    $total = 0;
                    $subjectScores = [];
                    
                    foreach ($cur->subjects as $sub) {
                        $subTotal = $stScores->where('subject_id', $sub->id)->sum('score');
                        $total += $subTotal;
                        
                        // Resolve grade for this subject
                        $subGrade = 'F';
                        foreach($gradeSettings as $gs) {
                            if ($subTotal >= $gs->min_score && $subTotal <= $gs->max_score) {
                                $subGrade = $gs->grade;
                                break;
                            }
                        }

                        $subjectScores["sub_{$sub->id}"] = [
                            'score' => round($subTotal, 2),
                            'grade' => $subGrade
                        ];
                    }

                    $stAvg = $subjectsCount > 0 ? round($total / $subjectsCount, 2) : 0;
                    
                    // Final Avg Grade
                    $finalGrade = 'F';
                    foreach($gradeSettings as $gs) {
                        if ($stAvg >= $gs->min_score && $stAvg <= $gs->max_score) {
                            $finalGrade = $gs->grade;
                            break;
                        }
                    }

                    $studentDetails[] = [
                        'code' => $st->code,
                        'name' => "{$st->last_name} {$st->first_name}",
                        'latin_name' => "{$st->latin_last_name} {$st->latin_first_name}",
                        'gender' => $st->gender,
                        'avatar' => $st->avatar,
                        'avg' => $stAvg,
                        'grade' => $finalGrade,
                        'is_passing' => $stAvg >= 50,
                        'scores' => $subjectScores
                    ];
                }

                if (count($studentDetails) > 0) {
                    $allAvgs = collect($studentDetails)->pluck('avg');
                    $avgScore = round($allAvgs->avg(), 2);
                    $passingCount = $allAvgs->filter(fn($a) => $a >= 50)->count();
                    $failingCount = $studentCount - $passingCount;
                }
            }

            return [
                'id' => $cur->id,
                'academic_year' => $cur->academicYear->name ?? '-',
                'semester' => $cur->semester->name ?? '-',
                'generation' => $cur->generation->name ?? '-',
                'year_level' => $cur->year_level,
                'major' => ($cur->majorDegreeLevel->major->name ?? '') . ' (' . ($cur->majorDegreeLevel->degreeLevel->name ?? '') . ')',
                'shift' => $cur->studyShift->name ?? '-',
                'student_count' => $studentCount,
                'subject_count' => $subjectsCount,
                'avg_score' => $avgScore,
                'passing_count' => $passingCount,
                'failing_count' => $failingCount,
                'subjects' => $cur->subjects->map(fn($s) => ['id' => $s->id, 'name' => $s->name]),
                'students' => $studentDetails,
                'filters' => [
                    'academic_year_id' => $cur->academic_year_id,
                    'semester_id' => $cur->semester_id,
                    'generation_id' => $cur->generation_id,
                    'major_degree_level_id' => $cur->major_degree_level_id,
                    'year_level' => $cur->year_level,
                    'shift_id' => $cur->shift_id,
                ]
            ];
        })->filter()->values();

        return Inertia::render('Educational/Score/MajorTotal/ByClass', [
            'classes' => $classes,
            'dropdowns' => $dropdowns,
            'filters' => $filters,
        ]);
    }

    public function index(Request $request)
    {
        $filters = $request->all();
        $academicYears = AcademicYear::orderBy('name', 'desc')->get(['id', 'name', 'generations']);
        $selectedYearId = $request->academic_year_id ?? $academicYears->first()?->id;

        $dropdowns = [
            'academicYears' => $academicYears,
            'generations' => $academicYears,
            'semesters' => $selectedYearId ? Semester::where('academic_year_id', $selectedYearId)->get(['id', 'name']) : collect(),
            'majors' => MajorDegreeLevel::getDropdownForUser(),
            'shifts' => StudyShift::get(['id', 'name']),
        ];

        $students = [];
        $subjects = [];

        if ($request->academic_year_id && $request->semester_id && $request->major_degree_level_id) {
            $gradeSettings = ScoreGradeSetting::orderByDesc('min_score')->get()->all();

            $enrollmentIds = DB::table('student_enrollments')
                ->join('curriculums', 'curriculums.id', '=', 'student_enrollments.curriculum_id')
                ->where('curriculums.academic_year_id', $request->academic_year_id)
                ->where('curriculums.major_degree_level_id', $request->major_degree_level_id)
                ->when($request->generation_id, fn($q, $v) => $q->where('curriculums.generation_id', $v))
                ->when($request->semester_id, fn($q, $v) => $q->where('curriculums.semester_id', $v))
                ->when($request->year_level, fn($q, $v) => $q->where('curriculums.year_level', $v))
                ->when($request->shift_id, fn($q, $v) => $q->where('curriculums.shift_id', $v))
                ->pluck('student_enrollments.id');

            // Get subjects from Curriculum system
            $curriculumIds = Curriculum::where('academic_year_id', $request->academic_year_id)
                ->where('major_degree_level_id', $request->major_degree_level_id)
                ->when($request->semester_id, fn($q, $v) => $q->where('semester_id', $v))
                ->when($request->generation_id, fn($q, $v) => $q->where('generation_id', $v))
                ->when($request->year_level, fn($q, $v) => $q->where('year_level', $v))
                ->when($request->shift_id, fn($q, $v) => $q->where('shift_id', $v))
                ->pluck('id');

            $subjects = CurriculumSubject::whereIn('curriculum_id', $curriculumIds)
                ->with('subject')
                ->get()
                ->map(fn($cs) => (object) [
                    'id' => $cs->subject_id,
                    'name' => $cs->subject->name ?? 'Unknown'
                ])
                ->unique('id')
                ->values();

            if ($subjects->isEmpty()) {
                $subjects = DB::table('timetables as t')
                    ->join('subjects as sub', 'sub.id', '=', 't.subject_id')
                    ->where('t.academic_year_id', $request->academic_year_id)
                    ->where('t.semester_id', $request->semester_id)
                    ->where('t.major_degree_level_id', $request->major_degree_level_id)
                    ->when($request->year_level, fn($q, $v) => $q->where('t.year_level', $v))
                    ->when($request->shift_id, fn($q, $v) => $q->where('t.shift_id', $v))
                    ->select(['sub.id', 'sub.name'])
                    ->distinct()
                    ->get();
            }

            if ($subjects->isEmpty() && $request->major_degree_level_id) {
                $mdl = MajorDegreeLevel::find($request->major_degree_level_id);
                $majorId = $mdl?->major_id;
                $subjects = $majorId ? DB::table('subjects')->where('major_id', $majorId)->get(['id', 'name']) : collect();
            }


            $enrollments = DB::table('student_enrollments as se')
                ->join('students as s', 's.id', '=', 'se.student_id')
                ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
                ->join('curriculums as c', 'c.id', '=', 'se.curriculum_id')
                ->where('c.academic_year_id', $request->academic_year_id)
                ->where('c.major_degree_level_id', $request->major_degree_level_id)
                ->when($request->generation_id, fn($q, $v) => $q->where('c.generation_id', $v))
                ->when($request->semester_id, fn($q, $v) => $q->where('c.semester_id', $v))
                ->when($request->year_level, fn($q, $v) => $q->where('c.year_level', $v))
                ->when($request->shift_id, fn($q, $v) => $q->where('c.shift_id', $v))
                ->when($request->search, function ($q, $search) {
                    $q->where(
                        fn($sub) => $sub->where('s.code', 'like', "%{$search}%")
                            ->orWhere('ui.latin_first_name', 'like', "%{$search}%")
                            ->orWhere('ui.latin_last_name', 'like', "%{$search}%")
                            ->orWhere('ui.first_name', 'like', "%{$search}%")
                            ->orWhere('ui.last_name', 'like', "%{$search}%")
                    );
                })
                ->select([
                    'se.id as enrollment_id',
                    's.id as student_id',
                    's.code',
                    'ui.latin_first_name',
                    'ui.latin_last_name',
                    'ui.first_name',
                    'ui.last_name',
                    'ui.avatar',
                    'ui.gender',
                    'ui.dob'
                ])
                ->get()->unique('student_id')->values();

            if ($enrollments->isNotEmpty()) {
                $scores = Score::whereIn('student_enrollment_id', $enrollments->pluck('enrollment_id'))
                    ->where('semester_id', $request->semester_id)->get()->groupBy('student_enrollment_id');
                $scoreTypes = ScoreType::all()->keyBy('id');
                $students = $enrollments->map(function ($e) use ($scores, $scoreTypes, $subjects, $gradeSettings, $request) {
                    $stScores = $scores->get($e->enrollment_id, collect());
                    $row = [
                        'enrollment_id' => $e->enrollment_id,
                        'student_id' => $e->student_id,
                        'code' => $e->code,
                        'khmer_name' => "{$e->last_name} {$e->first_name}",
                        'latin_name' => "{$e->latin_last_name} {$e->latin_first_name}",
                        'avatar' => $e->avatar,
                        'gender' => $e->gender,
                        'dob' => $e->dob,
                    ];

                    $grandTotal = 0;
                    foreach ($subjects as $sub) {
                        $subTotal = 0;
                        $subjectSemesterScores = $stScores->where('subject_id', $sub->id);

                        foreach ($subjectSemesterScores as $sc) {
                            $subTotal += $sc->score;
                        }

                        $row["sub_{$sub->id}"] = round($subTotal, 2);
                        $grandTotal += $subTotal;
                    }

                    $subjectCount = $subjects->count();
                    $avg = $subjectCount > 0 ? round($grandTotal / $subjectCount, 2) : 0;
                    $gradeInfo = $this->resolveGrade($avg, (int) $request->academic_year_id, $gradeSettings);
                    $row['total'] = round($grandTotal, 2);
                    $row['avg'] = $avg;
                    $row['gpa'] = $gradeInfo['gpa'];
                    $row['grade'] = $gradeInfo['grade'];
                    $row['description'] = $gradeInfo['description'];
                    $row['is_passing'] = $gradeInfo['is_passing'];
                    return $row;
                })->sortByDesc('total')->values();

                $rank = 0;
                $last = null;
                $students = $students->map(function ($row, $i) use (&$rank, &$last) {
                    if ($row['total'] !== $last)
                        $rank = $i + 1;
                    $row['rank'] = $rank;
                    $last = $row['total'];
                    return $row;
                });
            }
        }

        return Inertia::render('Educational/Score/MajorTotal/Index', [
            'data' => $students,
            'subjects' => $subjects,
            'dropdowns' => $dropdowns,
            'filters' => $filters,
            'grade_settings' => ScoreGradeSetting::where('academic_year_id', $filters['academic_year_id'] ?? null)
                ->orderByDesc('min_score')
                ->get(),
        ]);
    }

    /**
     * Handle quick save from the summary table
     */
    public function upsert(Request $request)
    {
        $data = $request->validate([
            'student_enrollment_id' => 'required',
            'subject_id' => 'required',
            'score_type_id' => 'required',
            'semester_id' => 'required',
            'score' => 'nullable|numeric|min:0|max:100',
        ]);

        Score::updateOrCreate(
            [
                'student_enrollment_id' => $data['student_enrollment_id'],
                'subject_id' => $data['subject_id'],
                'score_type_id' => $data['score_type_id'],
                'retake_attempt' => 1,
            ],
            [
                'semester_id' => $data['semester_id'],
                'score' => $data['score'],
                'teacher_id' => auth()->user()->teacher_id ?? null,
                'created_by_id' => auth()->id(),
            ]
        );

        return response()->json(['success' => true]);
    }

    public function saveSummary(Request $request)
    {
        $request->validate([
            'academic_year_id' => 'required',
            'semester_id' => 'required',
            'major_degree_level_id' => 'required',
        ]);

        // Load grade settings
        $gradeSettings = ScoreGradeSetting::orderByDesc('min_score')->get()->all();

        // 1. Get enrollments
        $enrollments = DB::table('student_enrollments as se')
            ->join('curriculums as c', 'c.id', '=', 'se.curriculum_id')
            ->where('c.academic_year_id', $request->academic_year_id)
            ->where('c.major_degree_level_id', $request->major_degree_level_id)
            ->when($request->generation_id, fn($q, $v) => $q->where('c.generation_id', $v))
            ->when($request->semester_id, fn($q, $v) => $q->where('c.semester_id', $v))
            ->when($request->year_level, fn($q, $v) => $q->where('c.year_level', $v))
            ->when($request->shift_id, fn($q, $v) => $q->where('c.shift_id', $v))
            ->select(['se.id as enrollment_id', 'se.student_id'])
            ->get();

        if ($enrollments->isEmpty()) {
            return back()->with('error', 'រកមិនឃើញទិន្នន័យចុះឈ្មោះនិស្សិតទេ។');
        }

        // 2. Get subjects (Curriculum -> Timetable -> Score)
        $curriculumIds = Curriculum::where('academic_year_id', $request->academic_year_id)
            ->where('major_degree_level_id', $request->major_degree_level_id)
            ->when($request->semester_id, fn($q, $v) => $q->where('semester_id', $v))
            ->when($request->year_level, fn($q, $v) => $q->where('year_level', $v))
            ->when($request->shift_id, fn($q, $v) => $q->where('shift_id', $v))
            ->pluck('id');

        $subjects = CurriculumSubject::whereIn('curriculum_id', $curriculumIds)
            ->pluck('subject_id')
            ->unique();

        if ($subjects->isEmpty()) {
            $subjects = Timetable::where('academic_year_id', $request->academic_year_id)
                ->where('semester_id', $request->semester_id)
                ->where('major_degree_level_id', $request->major_degree_level_id)
                ->pluck('subject_id')
                ->unique();
        }

        // 3. Get Scores
        $scores = Score::whereIn('student_enrollment_id', $enrollments->pluck('enrollment_id'))
            ->where('semester_id', $request->semester_id)
            ->get()
            ->groupBy('student_enrollment_id');

        // 4. Calculate and Save
        $studentsData = $enrollments->map(function ($e) use ($scores, $subjects, $gradeSettings, $request) {
            $stScores = $scores->get($e->enrollment_id, collect());
            $grandTotal = 0;
            $subjectScores = [];

            foreach ($subjects as $subId) {
                $subTotal = $stScores->where('subject_id', $subId)->sum('score');
                $subjectScores[$subId] = round($subTotal, 2);
                $grandTotal += $subTotal;
            }

            $subjectCount = $subjects->count();
            $avg = $subjectCount > 0 ? round($grandTotal / $subjectCount, 2) : 0;
            $gradeInfo = $this->resolveGrade($avg, (int) $request->academic_year_id, $gradeSettings);

            return [
                'enrollment_id' => $e->enrollment_id,
                'total' => round($grandTotal, 2),
                'avg' => $avg,
                'gpa' => $gradeInfo['gpa'],
                'grade' => $gradeInfo['grade'],
                'subject_scores' => $subjectScores
            ];
        })->sortByDesc('total')->values();

        // Ranks
        $rank = 0;
        $last = null;
        $studentsData = $studentsData->map(function ($row, $i) use (&$rank, &$last) {
            if ($row['total'] !== $last) $rank = $i + 1;
            $row['rank'] = $rank;
            $last = $row['total'];
            return $row;
        });

        DB::beginTransaction();
        try {
            foreach ($studentsData as $row) {
                // Save overall semester summary
                ScoreSummary::updateOrCreate(
                    [
                        'student_enrollment_id' => $row['enrollment_id'],
                        'semester_id' => $request->semester_id,
                        'subject_id' => null,
                    ],
                    [
                        'total_score' => $row['total'],
                        'average' => $row['avg'],
                        'gpa' => $row['gpa'],
                        'grade' => $row['grade'],
                        'rank' => $row['rank'],
                    ]
                );

                // Save per-subject summary
                foreach ($row['subject_scores'] as $subId => $total) {
                    ScoreSummary::updateOrCreate(
                        [
                            'student_enrollment_id' => $row['enrollment_id'],
                            'semester_id' => $request->semester_id,
                            'subject_id' => $subId,
                        ],
                        [
                            'total_score' => $total,
                        ]
                    );
                }
            }
            DB::commit();
            return back()->with('success', 'រក្សាទុកសង្ខេបពិន្ទុដោយជោគជ័យ។');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'មានបញ្ហាក្នុងការរក្សាទុក៖ ' . $e->getMessage());
        }
    }


    public function pdf(Request $request)
    {
        // ===== FILTERS =====
        $academicYear = AcademicYear::find($request->academic_year_id);
        $semester = Semester::find($request->semester_id);
        $major = MajorDegreeLevel::find($request->major_degree_level_id)?->major;
        $shift = StudyShift::find($request->shift_id);

        // Load grade settings
        $gradeSettings = ScoreGradeSetting::orderByDesc('min_score')->get()->all();

        // 1️⃣ Get enrollment IDs for this filter
        $enrollmentIds = DB::table('student_enrollments')
            ->join('curriculums', 'curriculums.id', '=', 'student_enrollments.curriculum_id')
            ->join('major_degree_levels', 'major_degree_levels.id', '=', 'curriculums.major_degree_level_id')
            ->where('curriculums.academic_year_id', $request->academic_year_id)
            ->where('curriculums.major_degree_level_id', $request->major_degree_level_id)
            ->when($request->generation_id, fn($q, $v) => $q->where('curriculums.generation_id', $v))
            ->when($request->semester_id, fn($q, $v) => $q->where('curriculums.semester_id', $v))
            ->when($request->year_level, fn($q, $v) => $q->where('curriculums.year_level', $v))
            ->when($request->shift_id, fn($q, $v) => $q->where('curriculums.shift_id', $v))
            ->pluck('student_enrollments.id');

        // 2️⃣ Get subjects (Curriculum -> Timetable -> Score -> Fallback)
        $curriculumSubjects = collect();
        $curriculums = Curriculum::where('academic_year_id', $request->academic_year_id)
            ->where('major_degree_level_id', $request->major_degree_level_id)
            ->when($request->year_level, fn($q, $v) => $q->where('year_level', $v))
            ->when($request->shift_id, fn($q, $v) => $q->where('shift_id', $v))
            ->get();

        foreach ($curriculums as $cur) {
            $curriculumSubjects = $curriculumSubjects->merge($cur->subjects->map(fn($s) => (object) [
                'id' => $s->id,
                'name' => $s->name
            ]));
        }

        $timetableSubjects = DB::table('timetables as t')
            ->join('subjects as sub', 'sub.id', '=', 't.subject_id')
            ->where('t.academic_year_id', $request->academic_year_id)
            ->where('t.semester_id', $request->semester_id)
            ->where('t.major_degree_level_id', $request->major_degree_level_id)
            ->when($request->year_level, fn($q, $v) => $q->where('t.year_level', $v))
            ->when($request->shift_id, fn($q, $v) => $q->where('t.shift_id', $v))
            ->select(['sub.id', 'sub.name'])
            ->distinct()
            ->get();

        $scoreSubjects = Score::whereIn('student_enrollment_id', $enrollmentIds)
            ->where('semester_id', $request->semester_id)
            ->join('subjects', 'subjects.id', '=', 'scores.subject_id')
            ->select(['subjects.id', 'subjects.name'])
            ->distinct()
            ->get();

        $subjects = $curriculumSubjects->merge($timetableSubjects)->merge($scoreSubjects)->unique('id');

        if ($subjects->isEmpty() && $request->major_degree_level_id) {
            $majorId = MajorDegreeLevel::find($request->major_degree_level_id)?->major_id;
            $subjects = $majorId ? DB::table('subjects')->where('major_id', $majorId)->get(['id', 'name']) : collect();
        }


        // 3️⃣ enrollments
        $enrollments = DB::table('student_enrollments as se')
            ->join('students as s', 's.id', '=', 'se.student_id')
            ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
            ->join('curriculums as c', 'c.id', '=', 'se.curriculum_id')
            ->join('major_degree_levels as mdl', 'mdl.id', '=', 'c.major_degree_level_id')
            ->where('c.academic_year_id', $request->academic_year_id)
            ->where('c.major_degree_level_id', $request->major_degree_level_id)
            ->when($request->generation_id, fn($q, $v) => $q->where('c.generation_id', $v))
            ->when($request->semester_id, fn($q, $v) => $q->where('c.semester_id', $v))
            ->when($request->year_level, fn($q, $v) => $q->where('c.year_level', $v))
            ->when($request->shift_id, fn($q, $v) => $q->where('c.shift_id', $v))
            ->select([
                'se.id as enrollment_id',
                's.id as student_id',
                's.code',
                'ui.first_name',
                'ui.last_name',
                'ui.latin_first_name',
                'ui.latin_last_name',
                'ui.gender',
                'ui.dob',
            ])
            ->get()
            ->unique('student_id')
            ->values();

        // 4️⃣ all scores
        $scores = Score::whereIn('student_enrollment_id', $enrollments->pluck('enrollment_id'))
            ->where('semester_id', $request->semester_id)
            ->get()
            ->groupBy('student_enrollment_id');

        $scoreTypes = ScoreType::all()->keyBy('id');

        // 5️⃣ calculate
        $students = $enrollments->map(function ($e) use ($scores, $scoreTypes, $subjects, $gradeSettings, $request) {
            $stScores = $scores->get($e->enrollment_id, collect());

            $row = [
                'code' => $e->code,
                'name_kh' => "{$e->last_name} {$e->first_name}",
                'name_en' => strtoupper("{$e->latin_last_name} {$e->latin_first_name}"),
                'gender' => $e->gender == 'M' ? 'ប្រុស' : 'ស្រី',
                'dob' => $e->dob,
            ];

            $grandTotal = 0;
            $subjectCount = $subjects->count();

            foreach ($subjects as $sub) {
                $subScores = $stScores->where('subject_id', $sub->id);
                $subTotal = 0;
                foreach ($subScores as $sc) {
                    $subTotal += $sc->score;
                }
                $row["sub_{$sub->id}"] = round($subTotal, 2);
                $subGradeInfo = $this->resolveGrade($subTotal, (int) $request->academic_year_id, $gradeSettings);
                $row["sub_grade_{$sub->id}"] = $subGradeInfo['grade'];

                $grandTotal += $subTotal;
            }

            $avg = $subjectCount > 0 ? round($grandTotal / $subjectCount, 2) : 0;

            // Resolve grade using ScoreGradeSetting
            $gradeInfo = $this->resolveGrade($avg, (int) $request->academic_year_id, $gradeSettings);

            $row['total'] = round($grandTotal, 2);
            $row['avg'] = $avg;
            $row['gpa'] = $gradeInfo['gpa'];
            $row['grade'] = $gradeInfo['grade'];
            $row['description'] = $gradeInfo['description'];
            $row['is_passing'] = $gradeInfo['is_passing'];

            return $row;
        })->sortByDesc('total')->values();

        // 6️⃣ ranking
        $rank = 0;
        $last = null;
        $students = $students->map(function ($row, $i) use (&$rank, &$last) {
            if ($row['total'] !== $last)
                $rank = $i + 1;
            $row['rank'] = $rank;
            $last = $row['total'];
            return $row;
        });

        // ===== PDF VIEW =====
        $html = view('Educational.pdf.major-total', [
            'students' => $students,
            'subjects' => $subjects,
            'academicYear' => $academicYear,
            'semester' => $semester,
            'major' => $major,
            'shift' => $shift,
            'yearLevel' => $request->year_level,
            'teacher' => Auth::user()->teacher ?? null,
            'date' => now()->format('d/m/Y'),
        ])->render();

        // ===== MPDF =====
        $mpdf = PdfService::createMpdf([
            'format' => 'A4-L',
            'margin_top' => 30,
            'margin_bottom' => 20,
        ]);

        $mpdf->SetFooter('ទំព័រ {PAGENO} នៃ {nbpg} || កាលបរិច្ឆេទ៖ {DATE j-m-Y}');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('major_summary_scores.pdf', 'I');
    }

    public function yearlyPdf(Request $request)
    {
        $academicYear = AcademicYear::find($request->academic_year_id);
        $major = MajorDegreeLevel::find($request->major_degree_level_id)?->major;

        $gradeSettings = ScoreGradeSetting::orderByDesc('min_score')->get()->all();

        $semesterIds = Semester::where('academic_year_id', $request->academic_year_id)->pluck('id');

        $enrollmentIds = DB::table('student_enrollments')
            ->join('curriculums', 'curriculums.id', '=', 'student_enrollments.curriculum_id')
            ->join('major_degree_levels', 'major_degree_levels.id', '=', 'curriculums.major_degree_level_id')
            ->where('curriculums.academic_year_id', $request->academic_year_id)
            ->where('curriculums.major_degree_level_id', $request->major_degree_level_id)
            ->when($request->year_level, fn($q, $v) => $q->where('curriculums.year_level', $v))
            ->pluck('student_enrollments.id');

        // Get subjects from Curriculum system
        $curriculumSubjects = collect();
        $curriculums = Curriculum::where('academic_year_id', $request->academic_year_id)
            ->where('major_degree_level_id', $request->major_degree_level_id)
            ->when($request->generation_id, fn($q, $v) => $q->where('generation_id', $v))
            ->when($request->semester_id, fn($q, $v) => $q->where('semester_id', $v))
            ->when($request->year_level, fn($q, $v) => $q->where('year_level', $v))
            ->with(['subjects', 'semester'])
            ->get();

        foreach ($curriculums as $cur) {
            $curriculumSubjects = $curriculumSubjects->merge($cur->subjects->map(fn($s) => (object) [
                'id' => $s->id,
                'name' => $s->name
            ]));
        }

        $timetableSubjects = DB::table('timetables as t')
            ->join('subjects as sub', 'sub.id', '=', 't.subject_id')
            ->where('t.academic_year_id', $request->academic_year_id)
            ->whereIn('t.semester_id', $semesterIds)
            ->where('t.major_degree_level_id', $request->major_degree_level_id)
            ->when($request->year_level, fn($q, $v) => $q->where('t.year_level', $v))
            ->select(['sub.id', 'sub.name'])
            ->distinct()
            ->get();

        $scoreSubjects = Score::whereIn('student_enrollment_id', $enrollmentIds)
            ->whereIn('semester_id', $semesterIds)
            ->join('subjects', 'subjects.id', '=', 'scores.subject_id')
            ->select(['subjects.id', 'subjects.name'])
            ->distinct()
            ->get();

        $subjects = $curriculumSubjects->merge($timetableSubjects)->merge($scoreSubjects)->unique('id');

        if ($subjects->isEmpty() && $request->major_degree_level_id) {
            $majorId = MajorDegreeLevel::find($request->major_degree_level_id)?->major_id;
            $subjects = $majorId ? DB::table('subjects')->where('major_id', $majorId)->get(['id', 'name']) : collect();
        }


        $enrollments = DB::table('student_enrollments as se')
            ->join('students as s', 's.id', '=', 'se.student_id')
            ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
            ->join('curriculums as c', 'c.id', '=', 'se.curriculum_id')
            ->where('c.academic_year_id', $request->academic_year_id)
            ->where('c.major_degree_level_id', $request->major_degree_level_id)
            ->when($request->generation_id, fn($q, $v) => $q->where('c.generation_id', $v))
            ->when($request->semester_id, fn($q, $v) => $q->where('c.semester_id', $v))
            ->when($request->year_level, fn($q, $v) => $q->where('c.year_level', $v))
            ->select([
                'se.id as enrollment_id',
                's.id as student_id',
                's.code',
                'ui.first_name',
                'ui.last_name',
                'ui.latin_first_name',
                'ui.latin_last_name',
                'ui.gender',
                'ui.dob',
            ])
            ->get()
            ->unique('student_id')
            ->values();

        $scores = Score::join('student_enrollments as se', 'se.id', '=', 'scores.student_enrollment_id')
            ->whereIn('se.student_id', $enrollments->pluck('student_id'))
            ->whereIn('scores.semester_id', $semesterIds)
            ->select('scores.*', 'se.student_id')
            ->get()
            ->groupBy('student_id');

        $scoreTypes = ScoreType::all()->keyBy('id');

        $students = $enrollments->map(function ($e) use ($scores, $scoreTypes, $subjects, $gradeSettings, $request) {
            $stScores = $scores->get($e->student_id, collect());

            $row = [
                'code' => $e->code,
                'name_kh' => "{$e->last_name} {$e->first_name}",
                'name_en' => strtoupper("{$e->latin_last_name} {$e->latin_first_name}"),
                'gender' => $e->gender == 'M' ? 'ប្រុស' : 'ស្រី',
                'dob' => $e->dob,
            ];

            $grandTotal = 0;
            $subjectCount = $subjects->count();

            foreach ($subjects as $sub) {
                $subScores = $stScores->where('subject_id', $sub->id);
                $subTotal = 0;
                foreach ($subScores as $sc) {
                    $subTotal += $sc->score;
                }
                $row["sub_{$sub->id}"] = round($subTotal, 2);
                $subGradeInfo = $this->resolveGrade($subTotal, (int) $request->academic_year_id, $gradeSettings);
                $row["sub_grade_{$sub->id}"] = $subGradeInfo['grade'];

                $grandTotal += $subTotal;
            }

            $avg = $subjectCount > 0 ? round($grandTotal / $subjectCount, 2) : 0;
            $gradeInfo = $this->resolveGrade($avg, (int) $request->academic_year_id, $gradeSettings);

            $row['total'] = round($grandTotal, 2);
            $row['avg'] = $avg;
            $row['gpa'] = $gradeInfo['gpa'];
            $row['grade'] = $gradeInfo['grade'];
            $row['description'] = $gradeInfo['description'];
            $row['is_passing'] = $gradeInfo['is_passing'];

            return $row;
        })->sortByDesc('total')->values();

        $rank = 0;
        $last = null;
        $students = $students->map(function ($row, $i) use (&$rank, &$last) {
            if ($row['total'] !== $last)
                $rank = $i + 1;
            $row['rank'] = $rank;
            $last = $row['total'];
            return $row;
        });

        $html = view('Educational.pdf.major-total', [
            'students' => $students,
            'subjects' => $subjects,
            'academicYear' => $academicYear,
            'semester' => (object) ['name' => 'ប្រចាំឆ្នាំ'],
            'major' => $major,
            'shift' => (object) ['name' => 'គ្រប់វេន'],
            'yearLevel' => $request->year_level,
            'teacher' => Auth::user()->teacher ?? null,
            'date' => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-L',
            'margin_top' => 30,
            'margin_bottom' => 20,
        ]);

        $mpdf->SetFooter('ទំព័រ {PAGENO} នៃ {nbpg} || កាលបរិច្ឆេទ៖ {DATE j-m-Y}');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('major_summary_yearly_scores.pdf', 'I');
    }

    public function downloadZip(Request $request)
    {
        $selectedAcademicYearId = $request->input('academic_years_id') ?? $request->input('academic_year_id');
        $semesterId = $request->input('semester_id');

        if (!$selectedAcademicYearId || !$semesterId) {
            return back()->with('error', 'សូមជ្រើសរើសឆ្នាំសិក្សា និងឆមាសសិន!');
        }

        $groups = Curriculum::where('academic_year_id', $selectedAcademicYearId)
            ->where('semester_id', $semesterId)
            ->with(['generation', 'majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'studyShift'])
            ->get();

        if ($groups->isEmpty()) {
            return back()->with('error', 'មិនមានទិន្នន័យពិន្ទុសម្រាប់លក្ខខណ្ឌនេះទេ!');
        }

        $zip = new \ZipArchive();
        $zipFileName = 'scores_' . now()->format('Ymd_His') . '.zip';
        $zipPath = tempnam(sys_get_temp_dir(), 'zip');

        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== TRUE) {
            return back()->with('error', 'Could not create ZIP file.');
        }

        $mpdfConfig = PdfService::getMpdfConfig([
            'format' => 'A4-L',
            'margin_top' => 30,
            'margin_bottom' => 20,
        ]);

        foreach ($groups as $group) {
            try {
                $ay = AcademicYear::find($selectedAcademicYearId);
                $sem = Semester::find($semesterId);
                $majorProp = $group->majorDegreeLevel->major;
                $shiftProp = $group->studyShift;
                $gradeSettings = ScoreGradeSetting::orderByDesc('min_score')->get()->all();

                $enrollmentIds = DB::table('student_enrollments')
                    ->join('curriculums', 'curriculums.id', '=', 'student_enrollments.curriculum_id')
                    ->where('curriculums.id', $group->id)
                    ->pluck('student_enrollments.id');

                if ($enrollmentIds->isEmpty()) continue;

                $subjects = DB::table('curriculum_subjects as cs')
                    ->join('subjects as sub', 'sub.id', '=', 'cs.subject_id')
                    ->where('cs.curriculum_id', $group->id)
                    ->select(['sub.id', 'sub.name'])
                    ->get();

                $enrollments = DB::table('student_enrollments as se')
                    ->join('students as s', 's.id', '=', 'se.student_id')
                    ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
                    ->whereIn('se.id', $enrollmentIds)
                    ->select(['se.id as enrollment_id', 's.code', 'ui.first_name', 'ui.last_name', 'ui.latin_first_name', 'ui.latin_last_name', 'ui.gender', 'ui.dob'])
                    ->get()->unique('student_id')->values();

                $scores = Score::whereIn('student_enrollment_id', $enrollmentIds)
                    ->where('semester_id', $semesterId)
                    ->get()
                    ->groupBy('student_enrollment_id');

                $students = $enrollments->map(function ($e) use ($scores, $subjects, $gradeSettings, $selectedAcademicYearId) {
                    $stScores = $scores->get($e->enrollment_id, collect());
                    $total = 0;
                    $subjectCount = $subjects->count();

                    foreach ($subjects as $sub) {
                        $subTotal = $stScores->where('subject_id', $sub->id)->sum('score');
                        $total += $subTotal;
                    }

                    $avg = $subjectCount > 0 ? round($total / $subjectCount, 2) : 0;
                    $gradeInfo = $this->resolveGrade($avg, (int) $selectedAcademicYearId, $gradeSettings);
                    return [
                        'code' => $e->code,
                        'name_kh' => "{$e->last_name} {$e->first_name}",
                        'name_en' => strtoupper("{$e->latin_last_name} {$e->latin_first_name}"),
                        'gender' => $e->gender == 'M' ? 'ប្រុស' : 'ស្រី',
                        'dob' => $e->dob,
                        'total' => round($total, 2),
                        'avg' => $avg,
                        'gpa' => $gradeInfo['gpa'],
                        'grade' => $gradeInfo['grade'],
                        'description' => $gradeInfo['description'],
                        'is_passing' => $gradeInfo['is_passing'],
                    ];
                })->sortByDesc('total')->values();

                $rank = 0; $last = null;
                $students = $students->map(function ($row, $i) use (&$rank, &$last) {
                    if ($row['total'] !== $last) $rank = $i + 1;
                    $row['rank'] = $rank;
                    $last = $row['total'];
                    return $row;
                });

                $html = view('Educational.pdf.major-total', [
                    'students' => $students,
                    'subjects' => $subjects,
                    'academicYear' => $ay,
                    'semester' => $sem,
                    'major' => $majorProp,
                    'shift' => $shiftProp,
                    'yearLevel' => $group->year_level,
                    'teacher' => null,
                    'date' => now()->format('d/m/Y'),
                ])->render();

                $mpdf = new \Mpdf\Mpdf($mpdfConfig);
                $mpdf->SetFooter('ទំព័រ {PAGENO} នៃ {nbpg} || កាលបរិច្ឆេទ៖ {DATE j-m-Y}');
                $mpdf->WriteHTML($html);
                $pdfContent = $mpdf->Output('', 'S');

                $genYearDir = ($group->generation->name ?? 'Gen ' . $group->generation_id) . " - Year " . $group->year_level;
                $majorDir = ($group->majorDegreeLevel->major->name ?? 'Unknown') . " (" . ($group->majorDegreeLevel->degreeLevel->name ?? '') . ")";
                $shiftFile = ($group->studyShift->name ?? 'Shift') . ".pdf";

                $zip->addFromString("$genYearDir/$majorDir/$shiftFile", $pdfContent);
                unset($mpdf, $html, $pdfContent);
            } catch (\Exception $e) { continue; }
        }

        $zip->close();
        while (ob_get_level()) ob_end_clean();

        if (!file_exists($zipPath) || filesize($zipPath) === 0) {
            return back()->with('error', 'Failed to generate ZIP.');
        }

        return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
    }
}
