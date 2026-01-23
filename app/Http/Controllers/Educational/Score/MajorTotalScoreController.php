<?php

namespace App\Http\Controllers\Educational\Score;

use App\Http\Controllers\Controller;
use App\Models\Educational\Score\Score;
use App\Models\Educational\Score\ScoreType;
use App\Models\Educational\AcademicYear;
use App\Models\Educational\Major;
use App\Models\Educational\Semester;
use App\Models\Educational\StudyShift as Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MajorTotalScoreController extends Controller
{
    public function index(Request $request)
    {
        /* =========================
         | 1. FILTERS
         ========================= */
        $filters = $request->only([
            'academic_year_id',
            'semester_id',
            'major_id',
            'year_level',
            'shift_id',
        ]);

        /* =========================
         | 2. DROPDOWNS
         ========================= */
        $academicYears = AcademicYear::orderBy('name', 'desc')->get(['id', 'name']);

        $selectedYearId = $filters['academic_year_id']
            ?? $academicYears->first()?->id;

        $dropdowns = [
            'academicYears' => $academicYears,
            'semesters' => $selectedYearId
                ? Semester::where('academic_year_id', $selectedYearId)->get(['id', 'name'])
                : collect(),
            'majors' => Major::get(['id', 'name']),
            'shifts' => Shift::get(['id', 'name_kh']),
        ];

        /* =========================
         | 3. DATA
         ========================= */
        $students = [];

        if (
            $request->academic_year_id &&
            $request->semester_id &&
            $request->major_id
        ) {
            // 1️⃣ enrollments
            $enrollments = DB::table('student_enrollments as se')
                ->join('students as s', 's.id', '=', 'se.student_id')
                ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')

                ->where('se.academic_year_id', $request->academic_year_id)
                ->where('se.major_id', $request->major_id)

                ->when(
                    $request->year_level,
                    fn($q, $v) => $q->where('se.year_level', $v)
                )
                ->when(
                    $request->shift_id,
                    fn($q, $v) => $q->where('se.shift_id', $v)
                )

                ->select([
                    'se.id as enrollment_id',
                    's.code',
                    'ui.latin_first_name',
                    'ui.latin_last_name',
                ])
                ->get();

            if ($enrollments->isNotEmpty()) {

                // 2️⃣ all scores for semester
                $scores = Score::whereIn(
                    'student_enrollment_id',
                    $enrollments->pluck('enrollment_id')
                )
                    ->where('semester_id', $request->semester_id)
                    ->get()
                    ->groupBy('student_enrollment_id');

                $scoreTypes = ScoreType::all()->keyBy('id');

                // 3️⃣ calculate total per student
                $students = $enrollments->map(function ($e) use ($scores, $scoreTypes) {
                    $stScores = $scores->get($e->enrollment_id, collect());

                    $total = 0;

                    foreach ($stScores as $sc) {
                        $weight = $scoreTypes[$sc->score_type_id]->weight ?? 0;
                        $total += $sc->score * ($weight / 100);
                    }

                    return [
                        'code'  => $e->code,
                        'name'  => "{$e->latin_last_name} {$e->latin_first_name}",
                        'total' => round($total, 2),
                    ];
                })->sortByDesc('total')->values();

                // 4️⃣ ranking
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

        return Inertia::render('Educational/Score/MajorTotal/Index', [
            'data'      => $students,
            'dropdowns' => $dropdowns,
            'filters'   => $filters,
        ]);
    }



    public function pdf(Request $request)
    {
        // ===== FILTERS =====
        $academicYear = AcademicYear::find($request->academic_year_id);
        $semester     = Semester::find($request->semester_id);
        $major        = Major::find($request->major_id);
        $shift        = Shift::find($request->shift_id);

        // ===== ENROLLMENTS =====
        $enrollments = DB::table('student_enrollments as se')
            ->join('students as s', 's.id', '=', 'se.student_id')
            ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
            ->where('se.academic_year_id', $request->academic_year_id)
            ->where('se.major_id', $request->major_id)
            ->when(
                $request->year_level,
                fn($q, $v) => $q->where('se.year_level', $v)
            )
            ->when(
                $request->shift_id,
                fn($q, $v) => $q->where('se.shift_id', $v)
            )
            ->select([
                'se.id as enrollment_id',
                's.code',
                'ui.latin_first_name',
                'ui.latin_last_name',
            ])
            ->get();

        // ===== SCORES =====
        $scores = Score::whereIn(
            'student_enrollment_id',
            $enrollments->pluck('enrollment_id')
        )
            ->where('semester_id', $request->semester_id)
            ->get()
            ->groupBy('student_enrollment_id');

        $scoreTypes = ScoreType::all()->keyBy('id');

        // ===== CALCULATE TOTAL =====
        $students = $enrollments->map(function ($e) use ($scores, $scoreTypes) {
            $stScores = $scores->get($e->enrollment_id, collect());

            $total = 0;
            foreach ($stScores as $sc) {
                $weight = $scoreTypes[$sc->score_type_id]->weight ?? 0;
                $total += $sc->score * ($weight / 100);
            }

            return [
                'code'  => $e->code,
                'name'  => "{$e->latin_last_name} {$e->latin_first_name}",
                'total' => round($total, 2),
            ];
        })->sortByDesc('total')->values();

        // ===== RANK =====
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

        // ===== PDF VIEW =====
        $html = view('Educational.pdf.major-total', [
            'students'     => $students,
            'academicYear' => $academicYear,
            'semester'     => $semester,
            'major'        => $major,
            'shift'        => $shift,
            'yearLevel'    => $request->year_level,
            'date'         => now()->format('d/m/Y'),
        ])->render();

        // ===== MPDF =====
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_top' => 30,
            'margin_bottom' => 20,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => ['R' => 'KhmerOSbattambang.ttf'],
                'muol' => ['R' => 'KHMMOOL.TTF'],
            ],
        ]);

        $mpdf->SetFont('battambang');
        $mpdf->SetFooter('ទំព័រ {PAGENO} នៃ {nbpg}');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('major_total_scores.pdf', 'I');
    }
}
