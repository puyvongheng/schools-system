<?php

namespace App\Http\Controllers\Educational\Score;

use App\Http\Controllers\Controller;
use App\Models\Educational\Score\Score;
use App\Models\Educational\Score\ScoreType;
use App\Models\Educational\Major;
use App\Models\Educational\Subject;
use App\Models\Educational\AcademicYear;
use App\Models\Educational\Semester;
use App\Models\Educational\Timetable;

use App\Models\Educational\StudyShift as Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ScoreController extends Controller
{
    public function index(Request $request)
    {
        /* =========================
         | 1. FILTERS
         ========================= */
        $filters = $request->only([
            'academic_year_id',
            'generation_id',
            'semester_id',
            'major_id',
            'subject_id',
            'year_level',
            'shift_id',
            'search',
        ]);

        /* =========================
         | 2. DROPDOWNS
         ========================= */
        $academicYears = AcademicYear::orderBy('name', 'desc') ->get(['id', 'name', 'generations']);

        $selectedYearId = $filters['academic_year_id'] ?? $academicYears->first()?->id;



        $subjectsQuery = Timetable::query()
            ->when(data_get($filters, 'academic_year_id'), fn($q, $v) => $q->where('academic_year_id', $v))
            ->when(data_get($filters, 'semester_id'), fn($q, $v) => $q->where('semester_id', $v))
            ->when(data_get($filters, 'major_id'), function ($q, $v) {
                $q->whereHas('majorDegreeLevel', fn($sq) => $sq->where('major_id', $v));
            })
            ->when(data_get($filters, 'year_level'), fn($q, $v) => $q->where('year_level', $v))
            ->when(data_get($filters, 'shift_id'), fn($q, $v) => $q->where('shift_id', $v));

        $subjects = $subjectsQuery->with('subject:id,name')->get()->pluck('subject')->unique('id')->filter()->values();

        if ($subjects->isEmpty() && data_get($filters, 'major_id')) {
            $subjects = Subject::where('major_id', data_get($filters, 'major_id'))->get(['id', 'name']);
        }




        $dropdowns = [
            'academicYears' => $academicYears,
            'semesters'     => $selectedYearId
                ? Semester::where('academic_year_id', $selectedYearId)->get(['id', 'name'])
                : collect(),
            'majors'        => Major::get(['id', 'name']),

            'subjects'      => $subjects,



            'scoreTypes'    => ScoreType::orderBy('id')->get(['id', 'name', 'max_score', 'weight']),
            'shifts'        => Shift::get(['id', 'name_kh']),
        ];

        /* =========================
         | 3. DATA
         ========================= */
        $students = [];

        if (
            $request->academic_year_id &&
            $request->major_id &&
            $request->subject_id &&
            $request->semester_id
        ) {
            $enrollments = DB::table('student_enrollments as se')
                ->join('students as s', 's.id', '=', 'se.student_id')
                ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')

                ->where('se.academic_year_id', $request->academic_year_id)
                ->where('se.major_id', $request->major_id)

                ->when(
                    $request->generation_id,
                    fn($q, $id) => $q->where('se.generation_id', $id)
                )
                ->when(
                    $request->year_level,
                    fn($q, $lvl) => $q->where('se.year_level', $lvl)
                )
                ->when(
                    $request->shift_id,
                    fn($q, $id) => $q->where('se.shift_id', $id)
                )
                ->when($request->search, function ($q, $search) {
                    $q->where(
                        fn($sub) =>
                        $sub->where('s.code', 'like', "%{$search}%")
                            ->orWhere('ui.latin_first_name', 'like', "%{$search}%")
                            ->orWhere('ui.latin_last_name', 'like', "%{$search}%")
                    );
                })

                ->select([
                    'se.id as enrollment_id',
                    's.id as student_id', // Add this

                    's.code',
                    'ui.latin_first_name',
                    'ui.latin_last_name',
                    'ui.avatar',
                ])
                ->get();

            if ($enrollments->isNotEmpty()) {
                $scores = Score::whereIn(
                    'student_enrollment_id',
                    $enrollments->pluck('enrollment_id')
                )
                    ->where('subject_id', $request->subject_id)
                    ->where('semester_id', $request->semester_id)
                    ->get()
                    ->groupBy('student_enrollment_id');

                $students = $enrollments->map(function ($e) use ($scores, $dropdowns) {
                    $stScores = $scores->get($e->enrollment_id, collect());

                    $row = [
                         'id'            => $e->student_id, // ✅ use student_id

                        'enrollment_id' => $e->enrollment_id,
                        'code'          => $e->code,
                        'name'          => "{$e->latin_last_name} {$e->latin_first_name}",
                        'avatar'        => $e->avatar,
                    ];

                    $total = 0;

                    foreach ($dropdowns['scoreTypes'] as $type) {
                        $val = $stScores
                            ->firstWhere('score_type_id', $type->id)
                            ?->score ?? 0;

                        $row["type_{$type->id}"] = ['value' => $val];

                        // ✅ weighted score
                        $total += $val * ($type->weight / 100);
                    }

                    $row['total'] = round($total, 2);
                    return $row;
                })->sortByDesc('total')->values();

                // Ranking (dense rank)
                $rank = 0;
                $last = null;

                $students = $students->map(function ($row, $i) use (&$rank, &$last) {
                    if ($row['total'] !== $last) {
                        $rank = $i + 1;
                    }
                    $row['rank'] = $rank;
                    $last = $row['total'];
                    return $row;
                });
            }
        }

        return Inertia::render('Educational/Score/Index', [
            'data'      => $students,
            'dropdowns' => $dropdowns,
            'filters'   => $filters,
            'score_types' => ScoreType::orderBy('id')->get(),
        ]);
    }

    public function upsert(Request $request)
    {
        $data = $request->validate([
            'student_enrollment_id' => 'required|exists:student_enrollments,id',
            'subject_id'            => 'required|exists:subjects,id',
            'score_type_id'         => 'required|exists:score_types,id',
            'semester_id'           => 'required|exists:semesters,id',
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
                'teacher_id'    => Auth::user()->teacher_id ?? null,
                'created_by_id' => Auth::id(),
            ]
        );

        return response()->json(['success' => true]);
    }




    public function pdf(Request $request)
    {
        // ១. ទាញទិន្នន័យ Filters ដូចក្នុង index
        $filters = $request->only(['academic_year_id', 'generation_id', 'semester_id', 'major_id', 'subject_id', 'year_level', 'shift_id', 'search']);

        // ២. ទាញយកទិន្នន័យចាំបាច់សម្រាប់ Header របាយការណ៍
        $major = Major::find($request->major_id);
        $subject = Subject::find($request->subject_id);
        $semester = Semester::find($request->semester_id);
        $scoreTypes = ScoreType::orderBy('id')->get(['id', 'name', 'weight']);

        $academicYear = AcademicYear::find($request->academic_year_id);
        $generation   = AcademicYear::find($request->generation_id);
        $shift        = Shift::find($request->shift_id);

        $teacher = Auth::user()?->teacher;



        // ៣. Query ទាញសិស្ស និងពិន្ទុ (ប្រើ Logic ដូចក្នុង index បេះបិទ)
        $enrollments = DB::table('student_enrollments as se')
            ->join('students as s', 's.id', '=', 'se.student_id')
            ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
            ->where('se.academic_year_id', $request->academic_year_id)
            ->where('se.major_id', $request->major_id)
            ->when($request->generation_id, fn($q, $id) => $q->where('se.generation_id', $id))
            ->when($request->year_level, fn($q, $lvl) => $q->where('se.year_level', $lvl))
            ->when($request->shift_id, fn($q, $id) => $q->where('se.shift_id', $id))
            ->select(['se.id as enrollment_id', 's.code', 'ui.latin_first_name', 'ui.latin_last_name', 'ui.gender'])
            ->get();

        $scores = Score::whereIn('student_enrollment_id', $enrollments->pluck('enrollment_id'))
            ->where('subject_id', $request->subject_id)
            ->where('semester_id', $request->semester_id)
            ->get()
            ->groupBy('student_enrollment_id');

        $students = $enrollments->map(function ($e) use ($scores, $scoreTypes) {
            $stScores = $scores->get($e->enrollment_id, collect());
            $row = [
                'code' => $e->code,
                'name' => "{$e->latin_last_name} {$e->latin_first_name}",
                'gender' => $e->gender == 'M' ? 'ប្រុស' : 'ស្រី',
            ];

            $total = 0;
            foreach ($scoreTypes as $type) {
                $val = $stScores->firstWhere('score_type_id', $type->id)?->score ?? 0;
                $row["type_{$type->id}"] = $val;
                $total += $val * ($type->weight / 100);
            }
            $row['total'] = round($total, 2);
            return $row;
        })->sortByDesc('total')->values();

        // គណនា Rank
        $rank = 0;
        $last = null;
        $students = $students->map(function ($row, $i) use (&$rank, &$last) {
            if ($row['total'] !== $last) $rank = $i + 1;
            $row['rank'] = $rank;
            $last = $row['total'];
            return $row;
        });

        // ៤. បង្កើត PDF ជាមួយ mPDF
        $html = view('Educational.pdf.scores', [
            'students'      => $students,

            'teacher'   => $teacher,

            'major'         => $major,
            'subject'       => $subject,
            'semester'      => $semester,
            'academicYear'  => $academicYear,
            'generation'    => $generation,
            'shift'         => $shift,
            'yearLevel'     => $request->year_level,
            'scoreTypes'    => $scoreTypes,
            'date'          => now()->format('d/m/Y'),
        ])->render();
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',  // Landscape A4
            // 'default_font' => 'siemreap',  // Good for default text

            'margin_top' => 35,      // space for header
            'margin_bottom' => 20,   // space for footer


            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'autoArabic' => true,
            'useSubstitutions' => false,

            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => [
                    'R' => 'KhmerOSbattambang.ttf',
                    'useOTL' => 0xFF,
                ],
                'Kantumruy_Pro' => [
                    'R' => 'Kantumruy_Pro/static/KantumruyPro-Regular.ttf',
                    'useOTL' => 0xFF,
                ],
                'muol' => [
                    'R' => 'KHMMOOL.TTF',
                    'useOTL' => 0xFF,
                ],
                'siemreap' => [
                    'R' => 'KhmerOSsiemreap.ttf',
                    'useOTL' => 0xFF,
                ],
                'tacteng' => [
                    'R' => 'TACTENG.TTF',
                ],
            ],


        ]);

        $mpdf->dpi = 300;

        $mpdf->SetFontSize(12);


        $mpdf->SetFooter('ទំព័រ {PAGENO} នៃ {nbpg} || កាលបរិច្ឆេទ៖ {DATE j-m-Y}');
        $mpdf->WriteHTML($html);


        return $mpdf->Output('student_scores.pdf', 'I');
    }

    public function dashboard(Request $request)
    {
        $filters = $request->only(['academic_year_id', 'semester_id', 'major_id']);

        // 1. Get Dropdowns
        $academicYears = AcademicYear::orderBy('name', 'desc')->get(['id', 'name']);
        $majors = Major::get(['id', 'name']);
        $semesters = Semester::when($request->academic_year_id, fn($q, $v) => $q->where('academic_year_id', $v))->get(['id', 'name']);

        // 2. Main Classes Query
        $classes = DB::table('student_enrollments as se')
            ->join('academic_years as ay', 'ay.id', '=', 'se.academic_year_id')
            ->join('majors as m', 'm.id', '=', 'se.major_id')
            ->join('study_shifts as sh', 'sh.id', '=', 'se.shift_id')
            ->join('semesters as sem', 'sem.academic_year_id', '=', 'ay.id')
            ->when($request->academic_year_id, fn($q, $v) => $q->where('ay.id', $v))
            ->when($request->semester_id, fn($q, $v) => $q->where('sem.id', $v))
            ->when($request->major_id, fn($q, $v) => $q->where('m.id', $v))
            ->select([
                'ay.id as academic_year_id',
                'ay.name as academic_year_name',
                'ay.generations',
                'sem.id as semester_id',
                'sem.name as semester_name',
                'm.id as major_id',
                'm.name as major_name',
                'se.year_level',
                'sh.id as shift_id',
                'sh.name_kh as shift_name',
                DB::raw('count(distinct se.student_id) as student_count')
            ])
            ->groupBy(['ay.id', 'ay.name', 'ay.generations', 'sem.id', 'sem.name', 'm.id', 'm.name', 'se.year_level', 'sh.id', 'sh.name_kh'])
            ->orderBy('ay.name', 'desc')
            ->orderBy('sem.name', 'asc')
            ->get();

        // 3. For each class, find Top 3 Students (Optional, only if student_count > 0)
        // Note: For large datasets, this should be optimized.
        $classes = $classes->map(function($cls) {
            $topStudents = DB::table('student_enrollments as se')
                ->join('students as s', 's.id', '=', 'se.student_id')
                ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
                ->where('se.academic_year_id', $cls->academic_year_id)
                ->where('se.major_id', $cls->major_id)
                ->where('se.year_level', $cls->year_level)
                ->where('se.shift_id', $cls->shift_id)
                ->select([
                    'se.id as enrollment_id',
                    'ui.latin_first_name',
                    'ui.latin_last_name',
                    'ui.avatar',
                    DB::raw(' (
                        SELECT SUM(sc.score * (st.weight / 100))
                        FROM scores sc
                        JOIN score_types st ON st.id = sc.score_type_id
                        WHERE sc.student_enrollment_id = se.id
                        AND sc.semester_id = ' . (int)$cls->semester_id . '
                    ) / NULLIF((
                        SELECT COUNT(DISTINCT subject_id)
                        FROM scores
                        WHERE student_enrollment_id = se.id
                        AND semester_id = ' . (int)$cls->semester_id . '
                    ), 0) as avg_score')
                ])
                ->orderByDesc('avg_score')
                ->limit(3)
                ->get();

            $cls->top_students = $topStudents;
            return $cls;
        });

        return Inertia::render('Educational/Score/Dashboard', [
            'classes' => $classes,
            'dropdowns' => [
                'academicYears' => $academicYears,
                'majors' => $majors,
                'semesters' => $semesters,
            ],
            'filters' => $filters
        ]);
    }

    public function certificatePdf(Request $request)
    {
        $enrollmentId = $request->enrollment_id;
        $semester_id   = $request->semester_id;
        $rank         = $request->rank;

        $e = DB::table('student_enrollments as se')
            ->join('students as s', 's.id', '=', 'se.student_id')
            ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
            ->join('academic_years as ay', 'ay.id', '=', 'se.academic_year_id')
            ->join('majors as m', 'm.id', '=', 'se.major_id')
            ->where('se.id', $enrollmentId)
            ->select([
                'se.id',
                'ui.latin_first_name', 'ui.latin_last_name', 'ui.gender',
                'ay.name as academic_year', 'm.name as major', 'se.year_level'
            ])
            ->first();

        if (!$e) return abort(404);

        $semester = \App\Models\Educational\Semester::find($semester_id);

        // Calculate scores for this student-semester
        $scoreData = DB::table('scores as sc')
            ->join('score_types as st', 'st.id', '=', 'sc.score_type_id')
            ->where('sc.student_enrollment_id', $enrollmentId)
            ->where('sc.semester_id', $semester_id)
            ->select([
                'sc.subject_id',
                DB::raw('SUM(sc.score * (st.weight / 100)) as weighted_score')
            ])
            ->groupBy('sc.subject_id')
            ->get();

        $totalScore = $scoreData->sum('weighted_score');
        $subjectCount = $scoreData->count();
        $avgScore = $subjectCount > 0 ? $totalScore / $subjectCount : 0;
        $gpa = ($avgScore / 100) * 4; // Simple conversion

        $html = view('Educational.pdf.certificate', [
            'student'    => $e,
            'semester'   => $semester,
            'rank'       => $rank,
            'totalScore' => round($totalScore, 2),
            'avgScore'   => round($avgScore, 2),
            'gpa'        => round($gpa, 2),
            'date'       => now()->format('d/m/Y'),
        ])->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_left' => 0,
            'margin_right' => 0,
            'margin_top' => 0,
            'margin_bottom' => 0,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => ['R' => 'KhmerOSbattambang.ttf', 'useOTL' => 0xFF],
                'muol'       => ['R' => 'KHMMOOL.TTF', 'useOTL' => 0xFF],
            ],
        ]);

        $mpdf->WriteHTML($html);
        return $mpdf->Output('certificate.pdf', 'I');
    }
}
