<?php

namespace App\Http\Controllers\Educational\Score;
use App\Http\Controllers\Controller;
use App\Models\Educational\Score\{Score,ScoreType,ScoreGradeSetting};
use App\Models\Educational\Structure\{Major, Subject};
use App\Models\Educational\Calendar\{AcademicYear, Semester};
use App\Models\Educational\Timetable\{Timetable,StudyShift};

use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB};
use Inertia\Inertia;

class MajorTotalScoreController extends Controller
{
    /**
     * Resolve grade info from ScoreGradeSetting for a given avg score and academic year.
     */
    private function resolveGrade(float $avg, int $academicYearId, array $gradeSettings): array
    {
        foreach ($gradeSettings as $gs) {
            if ($gs->academic_year_id == $academicYearId
                && $avg >= (float)$gs->min_score
                && $avg <= (float)$gs->max_score
            ) {
                return [
                    'gpa'         => (float)$gs->grade_point,
                    'grade'       => $gs->grade,
                    'description' => $gs->description,
                    'is_passing'  => (bool)$gs->is_passing,
                ];
            }
        }
        return ['gpa' => 0.0, 'grade' => 'F', 'description' => 'ធ្លាក់', 'is_passing' => false];
    }

    /**
     * Annual score summary (no semester filter — all semesters of the year).
     */
    public function yearlyIndex(Request $request)
    {
        $filters = $request->all();
        $academicYears = AcademicYear::orderBy('name', 'desc')->get(['id', 'name', 'generations']);

        $dropdowns = [
            'academicYears' => $academicYears,
            'generations'   => $academicYears,
            'majors'        => \App\Models\Educational\MajorDegreeLevel::with(['major:id,name', 'degreeLevel:id,name'])
                                ->get()
                                ->map(fn($mdl) => [
                                    'id' => $mdl->id,
                                    'name' => ($mdl->major->name ?? '') . ' (' . ($mdl->degreeLevel->name ?? '') . ')',
                                ]),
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
                ->when($request->year_level, fn($q, $v) => $q->where('curriculums.year_level', $v))
                ->pluck('student_enrollments.id');

            $subjects = DB::table('timetables as t')
                ->join('subjects as sub', 'sub.id', '=', 't.subject_id')
                ->where('t.academic_year_id', $request->academic_year_id)
                ->whereIn('t.semester_id', $semesterIds)
                ->where('t.major_degree_level_id', $request->major_degree_level_id)
                ->when($request->year_level, fn($q, $v) => $q->where('t.year_level', $v))
                ->select(['sub.id', 'sub.name'])
                ->distinct()
                ->get();

            if ($subjects->isEmpty() && $request->major_degree_level_id) {
                $majorId = \App\Models\Educational\MajorDegreeLevel::find($request->major_degree_level_id)?->major_id;
                $subjects = $majorId ? Subject::where('major_id', $majorId)->get(['id', 'name']) : collect();
            }

            $enrollments = DB::table('student_enrollments as se')
                ->join('students as s', 's.id', '=', 'se.student_id')
                ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
                ->join('curriculums as c', 'c.id', '=', 'se.curriculum_id')
                ->where('c.academic_year_id', $request->academic_year_id)
                ->where('c.major_degree_level_id', $request->major_degree_level_id)
                ->when($request->generation_id, fn($q, $v) => $q->where('c.generation_id', $v))
                ->when($request->year_level, fn($q, $v) => $q->where('c.year_level', $v))
                ->when($request->search, function ($q, $search) {
                    $q->where(fn($sub) => $sub->where('s.code', 'like', "%{$search}%")
                        ->orWhere('ui.latin_first_name', 'like', "%{$search}%")
                        ->orWhere('ui.latin_last_name', 'like', "%{$search}%")
                        ->orWhere('ui.first_name', 'like', "%{$search}%")
                        ->orWhere('ui.last_name', 'like', "%{$search}%")
                    );
                })
                ->select([
                    'se.id as enrollment_id', 's.id as student_id', 's.code',
                    'ui.latin_first_name', 'ui.latin_last_name',
                    'ui.first_name', 'ui.last_name', 'ui.avatar'
                ])
                ->get()->unique('student_id')->values();

            if ($enrollments->isNotEmpty()) {
                $scores = Score::whereIn('student_enrollment_id', $enrollments->pluck('enrollment_id'))
                    ->whereIn('semester_id', $semesterIds)->get()->groupBy('student_enrollment_id');
                $scoreTypes = ScoreType::all()->keyBy('id');

                $students = $enrollments->map(function ($e) use ($scores, $scoreTypes, $subjects, $gradeSettings, $request) {
                    $stScores = $scores->get($e->enrollment_id, collect());
                    $row = [
                        'enrollment_id' => $e->enrollment_id,
                        'student_id'    => $e->student_id,
                        'code'          => $e->code,
                        'khmer_name'    => "{$e->last_name} {$e->first_name}",
                        'latin_name'    => "{$e->latin_last_name} {$e->latin_first_name}",
                        'avatar'        => $e->avatar,
                    ];
                    $grandTotal = 0;
                    foreach ($subjects as $sub) {
                        $subTotal = 0;
                        foreach ($stScores->where('subject_id', $sub->id) as $sc) {
                            $weight = $scoreTypes[$sc->score_type_id]->weight ?? 0;
                            $subTotal += $sc->score * ($weight / 100);
                        }
                        $row["sub_{$sub->id}"] = round($subTotal, 2);
                        $grandTotal += $subTotal;
                    }
                    $avg = count($subjects) > 0 ? round($grandTotal / count($subjects), 2) : 0;
                    $gradeInfo = $this->resolveGrade($avg, (int)$request->academic_year_id, $gradeSettings);
                    $row['total'] = round($grandTotal, 2); $row['avg'] = $avg;
                    $row['gpa'] = $gradeInfo['gpa']; $row['grade'] = $gradeInfo['grade'];
                    $row['description'] = $gradeInfo['description']; $row['is_passing'] = $gradeInfo['is_passing'];
                    return $row;
                })->sortByDesc('total')->values();

                $rank = 0; $last = null;
                $students = $students->map(function ($row, $i) use (&$rank, &$last) {
                    if ($row['total'] !== $last) $rank = $i + 1;
                    $row['rank'] = $rank; $last = $row['total'];
                    return $row;
                });
            }
        }

        return Inertia::render('Educational/Score/MajorTotal/YearlyIndex', [
            'data'      => $students,
            'subjects'  => $subjects,
            'dropdowns' => $dropdowns,
            'filters'   => $filters,
        ]);
    }

    public function index(Request $request)
    {
        $filters = $request->all();
        $academicYears = AcademicYear::orderBy('name', 'desc')->get(['id', 'name', 'generations']);
        $selectedYearId = $request->academic_year_id ?? $academicYears->first()?->id;

        $dropdowns = [
            'academicYears' => $academicYears,
            'generations'   => $academicYears,
            'semesters'     => $selectedYearId ? Semester::where('academic_year_id', $selectedYearId)->get(['id', 'name']) : collect(),
            'majors'        => \App\Models\Educational\MajorDegreeLevel::with(['major:id,name', 'degreeLevel:id,name'])
                                ->get()
                                ->map(fn($mdl) => [
                                    'id' => $mdl->id,
                                    'name' => ($mdl->major->name ?? '') . ' (' . ($mdl->degreeLevel->name ?? '') . ')',
                                ]),
            'shifts'        => StudyShift::get(['id', 'name']),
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
                ->when($request->year_level, fn($q, $v) => $q->where('curriculums.year_level', $v))
                ->when($request->shift_id, fn($q, $v) => $q->where('curriculums.shift_id', $v))
                ->pluck('student_enrollments.id');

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

            if ($subjects->isEmpty() && $request->major_degree_level_id) {
                $majorId = \App\Models\Educational\MajorDegreeLevel::find($request->major_degree_level_id)?->major_id;
                $subjects = $majorId ? Subject::where('major_id', $majorId)->get(['id', 'name']) : collect();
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
                ->when($request->search, function ($q, $search) {
                    $q->where(fn($sub) => $sub->where('s.code', 'like', "%{$search}%")
                        ->orWhere('ui.latin_first_name', 'like', "%{$search}%")
                        ->orWhere('ui.latin_last_name', 'like', "%{$search}%")
                        ->orWhere('ui.first_name', 'like', "%{$search}%")
                        ->orWhere('ui.last_name', 'like', "%{$search}%")
                    );
                })
                ->select([
                    'se.id as enrollment_id', 's.id as student_id', 's.code',
                    'ui.latin_first_name', 'ui.latin_last_name',
                    'ui.first_name', 'ui.last_name', 'ui.avatar'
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
                        'student_id'    => $e->student_id,
                        'code'          => $e->code,
                        'khmer_name'    => "{$e->last_name} {$e->first_name}",
                        'latin_name'    => "{$e->latin_last_name} {$e->latin_first_name}",
                        'avatar'        => $e->avatar,
                    ];
                    $grandTotal = 0;
                    foreach ($subjects as $sub) {
                        $subTotal = 0;
                        foreach ($stScores->where('subject_id', $sub->id) as $sc) {
                            $weight = $scoreTypes[$sc->score_type_id]->weight ?? 0;
                            $subTotal += $sc->score * ($weight / 100);
                        }
                        $row["sub_{$sub->id}"] = round($subTotal, 2);
                        $grandTotal += $subTotal;
                    }
                    $avg = count($subjects) > 0 ? round($grandTotal / count($subjects), 2) : 0;
                    $gradeInfo = $this->resolveGrade($avg, (int)$request->academic_year_id, $gradeSettings);
                    $row['total'] = round($grandTotal, 2); $row['avg'] = $avg;
                    $row['gpa'] = $gradeInfo['gpa']; $row['grade'] = $gradeInfo['grade'];
                    $row['description'] = $gradeInfo['description']; $row['is_passing'] = $gradeInfo['is_passing'];
                    return $row;
                })->sortByDesc('total')->values();

                $rank = 0; $last = null;
                $students = $students->map(function ($row, $i) use (&$rank, &$last) {
                    if ($row['total'] !== $last) $rank = $i + 1;
                    $row['rank'] = $rank; $last = $row['total'];
                    return $row;
                });
            }
        }

        return Inertia::render('Educational/Score/MajorTotal/Index', [
            'data'      => $students,
            'subjects'  => $subjects,
            'dropdowns' => $dropdowns,
            'filters'   => $filters,
        ]);
    }

    /**
     * Handle quick save from the summary table
     */
    public function upsert(Request $request)
    {
        $data = $request->validate([
            'student_enrollment_id' => 'required',
            'subject_id'            => 'required',
            'score_type_id'         => 'required',
            'semester_id'           => 'required',
            'score'                 => 'nullable|numeric|min:0|max:100',
        ]);

        Score::updateOrCreate(
            [
                'student_enrollment_id' => $data['student_enrollment_id'],
                'subject_id'            => $data['subject_id'],
                'score_type_id'         => $data['score_type_id'],
                'retake_attempt'        => 1,
            ],
            [
                'semester_id'   => $data['semester_id'],
                'score'         => $data['score'],
                'teacher_id'    => auth()->user()->teacher_id ?? null,
                'created_by_id' => auth()->id(),
            ]
        );

        return response()->json(['success' => true]);
    }


    public function pdf(Request $request)
    {
        // ===== FILTERS =====
        $academicYear = AcademicYear::find($request->academic_year_id);
        $semester     = Semester::find($request->semester_id);
        $major        = \App\Models\Educational\MajorDegreeLevel::find($request->major_degree_level_id)?->major;
        $shift        = StudyShift::find($request->shift_id);

        // Load grade settings
        $gradeSettings = ScoreGradeSetting::orderByDesc('min_score')->get()->all();

        // 1️⃣ Get enrollment IDs for this filter
        $enrollmentIds = DB::table('student_enrollments')
            ->join('curriculums', 'curriculums.id', '=', 'student_enrollments.curriculum_id')
            ->join('major_degree_levels', 'major_degree_levels.id', '=', 'curriculums.major_degree_level_id')
            ->where('curriculums.academic_year_id', $request->academic_year_id)
            ->where('curriculums.major_degree_level_id', $request->major_degree_level_id)
            ->when($request->year_level, fn($q, $v) => $q->where('curriculums.year_level', $v))
            ->when($request->shift_id, fn($q, $v) => $q->where('curriculums.shift_id', $v))
            ->pluck('student_enrollments.id');

        // 2️⃣ Get subjects (Timetable or Fallback)
        $timetableSubjects = DB::table('timetables as t')
            ->join('subjects as sub', 'sub.id', '=', 't.subject_id')
            ->join('major_degree_levels as mdl', 'mdl.id', '=', 't.major_degree_level_id')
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

        $subjects = $timetableSubjects->merge($scoreSubjects)->unique('id');

        if ($subjects->isEmpty() && $request->major_degree_level_id) {
            $majorId = \App\Models\Educational\MajorDegreeLevel::find($request->major_degree_level_id)?->major_id;
            $subjects = $majorId ? DB::table('subjects')
                ->where('major_id', $majorId)
                ->select(['id', 'name'])
                ->get() : collect();
        }

        // 3️⃣ enrollments
        $enrollments = DB::table('student_enrollments as se')
            ->join('students as s', 's.id', '=', 'se.student_id')
            ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
            ->join('curriculums as c', 'c.id', '=', 'se.curriculum_id')
            ->join('major_degree_levels as mdl', 'mdl.id', '=', 'c.major_degree_level_id')
            ->where('c.academic_year_id', $request->academic_year_id)
            ->where('c.major_degree_level_id', $request->major_degree_level_id)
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
                'code'   => $e->code,
                'name_kh'=> "{$e->last_name} {$e->first_name}",
                'name_en'=> strtoupper("{$e->latin_last_name} {$e->latin_first_name}"),
                'gender' => $e->gender == 'M' ? 'ប្រុស' : 'ស្រី',
                'dob'    => $e->dob,
            ];

            $grandTotal = 0;
            $subjectCount = $subjects->count();

            foreach ($subjects as $sub) {
                $subScores = $stScores->where('subject_id', $sub->id);
                $subTotal = 0;
                foreach ($subScores as $sc) {
                    $weight = $scoreTypes[$sc->score_type_id]->weight ?? 0;
                    $subTotal += $sc->score * ($weight / 100);
                }
                $row["sub_{$sub->id}"] = round($subTotal, 2);
                $subGradeInfo = $this->resolveGrade($subTotal, (int)$request->academic_year_id, $gradeSettings);
                $row["sub_grade_{$sub->id}"] = $subGradeInfo['grade'];
                
                $grandTotal += $subTotal;
            }

            $avg = $subjectCount > 0 ? round($grandTotal / $subjectCount, 2) : 0;

            // Resolve grade using ScoreGradeSetting
            $gradeInfo = $this->resolveGrade($avg, (int)$request->academic_year_id, $gradeSettings);

            $row['total']       = round($grandTotal, 2);
            $row['avg']         = $avg;
            $row['gpa']         = $gradeInfo['gpa'];
            $row['grade']       = $gradeInfo['grade'];
            $row['description'] = $gradeInfo['description'];
            $row['is_passing']  = $gradeInfo['is_passing'];

            return $row;
        })->sortByDesc('total')->values();

        // 6️⃣ ranking
        $rank = 0;
        $last = null;
        $students = $students->map(function ($row, $i) use (&$rank, &$last) {
            if ($row['total'] !== $last) $rank = $i + 1;
            $row['rank'] = $rank;
            $last = $row['total'];
            return $row;
        });

        // ===== PDF VIEW =====
        $html = view('Educational.pdf.major-total', [
            'students'     => $students,
            'subjects'     => $subjects,
            'academicYear' => $academicYear,
            'semester'     => $semester,
            'major'        => $major,
            'shift'        => $shift,
            'yearLevel'    => $request->year_level,
            'teacher'      => Auth::user()->teacher ?? null,
            'date'         => now()->format('d/m/Y'),
        ])->render();

        // ===== MPDF =====
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_top' => 30,
            'margin_bottom' => 20,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => ['R' => 'KhmerOSbattambang.ttf', 'useOTL' => 0xFF],
                'muol' => ['R' => 'KHMMOOL.TTF', 'useOTL' => 0xFF],
            ],
        ]);

        $mpdf->SetFooter('ទំព័រ {PAGENO} នៃ {nbpg} || កាលបរិច្ឆេទ៖ {DATE j-m-Y}');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('major_summary_scores.pdf', 'I');
    }

    public function yearlyPdf(Request $request)
    {
        $academicYear = AcademicYear::find($request->academic_year_id);
        $major        = \App\Models\Educational\MajorDegreeLevel::find($request->major_degree_level_id)?->major;

        $gradeSettings = ScoreGradeSetting::orderByDesc('min_score')->get()->all();

        $semesterIds = Semester::where('academic_year_id', $request->academic_year_id)->pluck('id');

        $enrollmentIds = DB::table('student_enrollments')
            ->join('curriculums', 'curriculums.id', '=', 'student_enrollments.curriculum_id')
            ->join('major_degree_levels', 'major_degree_levels.id', '=', 'curriculums.major_degree_level_id')
            ->where('curriculums.academic_year_id', $request->academic_year_id)
            ->where('curriculums.major_degree_level_id', $request->major_degree_level_id)
            ->when($request->year_level, fn($q, $v) => $q->where('curriculums.year_level', $v))
            ->pluck('student_enrollments.id');

        $timetableSubjects = DB::table('timetables as t')
            ->join('subjects as sub', 'sub.id', '=', 't.subject_id')
            ->join('major_degree_levels as mdl', 'mdl.id', '=', 't.major_degree_level_id')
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

        $subjects = $timetableSubjects->merge($scoreSubjects)->unique('id');

        if ($subjects->isEmpty() && $request->major_degree_level_id) {
            $majorId = \App\Models\Educational\MajorDegreeLevel::find($request->major_degree_level_id)?->major_id;
            $subjects = $majorId ? DB::table('subjects')
                ->where('major_id', $majorId)
                ->select(['id', 'name'])
                ->get() : collect();
        }

        $enrollments = DB::table('student_enrollments as se')
            ->join('students as s', 's.id', '=', 'se.student_id')
            ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
            ->join('curriculums as c', 'c.id', '=', 'se.curriculum_id')
            ->where('c.academic_year_id', $request->academic_year_id)
            ->where('c.major_degree_level_id', $request->major_degree_level_id)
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

        $scores = Score::whereIn('student_enrollment_id', $enrollments->pluck('enrollment_id'))
            ->whereIn('semester_id', $semesterIds)
            ->get()
            ->groupBy('student_enrollment_id');

        $scoreTypes = ScoreType::all()->keyBy('id');

        $students = $enrollments->map(function ($e) use ($scores, $scoreTypes, $subjects, $gradeSettings, $request) {
            $stScores = $scores->get($e->enrollment_id, collect());

            $row = [
                'code'   => $e->code,
                'name_kh'=> "{$e->last_name} {$e->first_name}",
                'name_en'=> strtoupper("{$e->latin_last_name} {$e->latin_first_name}"),
                'gender' => $e->gender == 'M' ? 'ប្រុស' : 'ស្រី',
                'dob'    => $e->dob,
            ];

            $grandTotal = 0;
            $subjectCount = $subjects->count();

            foreach ($subjects as $sub) {
                $subScores = $stScores->where('subject_id', $sub->id);
                $subTotal = 0;
                foreach ($subScores as $sc) {
                    $weight = $scoreTypes[$sc->score_type_id]->weight ?? 0;
                    $subTotal += $sc->score * ($weight / 100);
                }
                $row["sub_{$sub->id}"] = round($subTotal, 2);
                $subGradeInfo = $this->resolveGrade($subTotal, (int)$request->academic_year_id, $gradeSettings);
                $row["sub_grade_{$sub->id}"] = $subGradeInfo['grade'];
                
                $grandTotal += $subTotal;
            }

            $avg = $subjectCount > 0 ? round($grandTotal / $subjectCount, 2) : 0;
            $gradeInfo = $this->resolveGrade($avg, (int)$request->academic_year_id, $gradeSettings);

            $row['total']       = round($grandTotal, 2);
            $row['avg']         = $avg;
            $row['gpa']         = $gradeInfo['gpa'];
            $row['grade']       = $gradeInfo['grade'];
            $row['description'] = $gradeInfo['description'];
            $row['is_passing']  = $gradeInfo['is_passing'];

            return $row;
        })->sortByDesc('total')->values();

        $rank = 0;
        $last = null;
        $students = $students->map(function ($row, $i) use (&$rank, &$last) {
            if ($row['total'] !== $last) $rank = $i + 1;
            $row['rank'] = $rank;
            $last = $row['total'];
            return $row;
        });

        $html = view('Educational.pdf.major-total', [
            'students'     => $students,
            'subjects'     => $subjects,
            'academicYear' => $academicYear,
            'semester'     => (object)['name' => 'ប្រចាំឆ្នាំ'],
            'major'        => $major,
            'shift'        => (object)['name' => 'គ្រប់វេន'],
            'yearLevel'    => $request->year_level,
            'teacher'      => Auth::user()->teacher ?? null,
            'date'         => now()->format('d/m/Y'),
        ])->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_top' => 30,
            'margin_bottom' => 20,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => ['R' => 'KhmerOSbattambang.ttf', 'useOTL' => 0xFF],
                'muol' => ['R' => 'KHMMOOL.TTF', 'useOTL' => 0xFF],
            ],
        ]);

        $mpdf->SetFooter('ទំព័រ {PAGENO} នៃ {nbpg} || កាលបរិច្ឆេទ៖ {DATE j-m-Y}');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('major_summary_yearly_scores.pdf', 'I');
    }
}
