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
use Illuminate\Support\Facades\Auth;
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
        $academicYears = AcademicYear::orderBy('name', 'desc')->get(['id', 'name', 'generations']);

        $selectedYearId = $filters['academic_year_id']
            ?? $academicYears->first()?->id;

        $dropdowns = [
            'academicYears' => $academicYears,
            'semesters' => $selectedYearId
                ? Semester::where('academic_year_id', $selectedYearId)->get(['id', 'name'])
                : collect(),
            'majors'        => Major::get(['id', 'name']),
            'scoreTypes'    => ScoreType::orderBy('id')->get(['id', 'name', 'max_score', 'weight']),
            'shifts'        => Shift::get(['id', 'name']),
        ];

        /* =========================
         | 3. DATA
         ========================= */
        $students = [];
        $subjects = [];

        if (
            $request->academic_year_id &&
            $request->semester_id &&
            $request->major_id
        ) {
            // 1️⃣ Get enrollment IDs for this filter (needed for fallback)
            $enrollmentIds = DB::table('student_enrollments')
                ->where('academic_year_id', $request->academic_year_id)
                ->where('major_id', $request->major_id)
                ->when($request->year_level, fn($q, $v) => $q->where('year_level', $v))
                ->when($request->shift_id, fn($q, $v) => $q->where('shift_id', $v))
                ->pluck('id');

            // 2️⃣ Get subjects from Timetable (Official)
            $timetableSubjects = DB::table('timetables as t')
                ->join('subjects as sub', 'sub.id', '=', 't.subject_id')
                ->join('major_degree_levels as mdl', 'mdl.id', '=', 't.major_degree_level_id')
                ->where('t.academic_year_id', $request->academic_year_id)
                ->where('t.semester_id', $request->semester_id)
                ->where('mdl.major_id', $request->major_id)
                ->when($request->year_level, fn($q, $v) => $q->where('t.year_level', $v))
                ->when($request->shift_id, fn($q, $v) => $q->where('t.shift_id', $v))
                ->select(['sub.id', 'sub.name'])
                ->distinct()
                ->get();

            // 3️⃣ Get subjects that already have scores for these students
            $scoreSubjects = Score::whereIn('student_enrollment_id', $enrollmentIds)
                ->where('semester_id', $request->semester_id)
                ->join('subjects', 'subjects.id', '=', 'scores.subject_id')
                ->select(['subjects.id', 'subjects.name'])
                ->distinct()
                ->get();

            // 4️⃣ Combine and Fallback to all Major subjects if both are empty
            $subjects = $timetableSubjects->merge($scoreSubjects)->unique('id');

            if ($subjects->isEmpty()) {
                $subjects = DB::table('subjects')
                    ->where('major_id', $request->major_id)
                    ->select(['id', 'name'])
                    ->get();
            }

            // 5️⃣ enrollments
            $enrollments = DB::table('student_enrollments as se')
                ->join('students as s', 's.id', '=', 'se.student_id')
                ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
                ->where('se.academic_year_id', $request->academic_year_id)
                ->where('se.major_id', $request->major_id)
                ->when($request->year_level, fn($q, $v) => $q->where('se.year_level', $v))
                ->when($request->shift_id, fn($q, $v) => $q->where('se.shift_id', $v))
                ->select([
                    'se.id as enrollment_id',
                    's.code',
                    'ui.latin_first_name',
                    'ui.latin_last_name',
                    'ui.avatar',
                ])
                ->get();

            if ($enrollments->isNotEmpty()) {
                // 6️⃣ all scores for semester
                $scores = Score::whereIn('student_enrollment_id', $enrollments->pluck('enrollment_id'))
                    ->where('semester_id', $request->semester_id)
                    ->get()
                    ->groupBy('student_enrollment_id');

                $scoreTypes = ScoreType::all()->keyBy('id');

                // 7️⃣ calculate per-subject and total per student
                $students = $enrollments->map(function ($e) use ($scores, $scoreTypes, $subjects) {
                    $stScores = $scores->get($e->enrollment_id, collect());
                    
                    $row = [
                        'enrollment_id' => $e->enrollment_id,
                        'code'          => $e->code,
                        'name'          => "{$e->latin_last_name} {$e->latin_first_name}",
                        'avatar'        => $e->avatar,
                    ];

                    $grandTotal = 0;
                    $subjectCount = $subjects->count();

                    foreach ($subjects as $sub) {
                        $subScores = $stScores->where('subject_id', $sub->id);
                        $subTotal = 0;
                        
                        foreach ($subScores as $sc) {
                            $weight = $scoreTypes[$sc->score_type_id]->weight ?? 0;
                            // If weight is 0 or no specific types, maybe they enter total directly?
                            // For now, follow the weighted logic
                            $subTotal += $sc->score * ($weight / 100);
                        }
                        
                        // Also get the raw score if it's a specific type (e.g. Final)
                        // for editing purposes we'll handle saving to a specific type
                        
                        $row["sub_{$sub->id}"] = round($subTotal, 2);
                        // Store individual scores for editing
                        foreach($scoreTypes as $tid => $t) {
                             $row["sub_{$sub->id}_type_{$tid}"] = $subScores->firstWhere('score_type_id', $tid)?->score ?? null;
                        }

                        $grandTotal += $subTotal;
                    }

                    $row['total'] = round($grandTotal, 2);
                    $row['avg']   = $subjectCount > 0 ? round($grandTotal / $subjectCount, 2) : 0;
                    
                    return $row;
                })->sortByDesc('total')->values();

                // 8️⃣ ranking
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

        $dropdowns['scoreTypes'] = ScoreType::orderBy('id')->get(['id', 'name', 'weight']);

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
        $major        = Major::find($request->major_id);
        $shift        = Shift::find($request->shift_id);

        // 1️⃣ Get enrollment IDs for this filter
        $enrollmentIds = DB::table('student_enrollments')
            ->where('academic_year_id', $request->academic_year_id)
            ->where('major_id', $request->major_id)
            ->when($request->year_level, fn($q, $v) => $q->where('year_level', $v))
            ->when($request->shift_id, fn($q, $v) => $q->where('shift_id', $v))
            ->pluck('id');

        // 2️⃣ Get subjects (Timetable or Fallback)
        $timetableSubjects = DB::table('timetables as t')
            ->join('subjects as sub', 'sub.id', '=', 't.subject_id')
            ->join('major_degree_levels as mdl', 'mdl.id', '=', 't.major_degree_level_id')
            ->where('t.academic_year_id', $request->academic_year_id)
            ->where('t.semester_id', $request->semester_id)
            ->where('mdl.major_id', $request->major_id)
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

        if ($subjects->isEmpty() && $request->major_id) {
            $subjects = DB::table('subjects')
                ->where('major_id', $request->major_id)
                ->select(['id', 'name'])
                ->get();
        }

        // 3️⃣ enrollments
        $enrollments = DB::table('student_enrollments as se')
            ->join('students as s', 's.id', '=', 'se.student_id')
            ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
            ->where('se.academic_year_id', $request->academic_year_id)
            ->where('se.major_id', $request->major_id)
            ->when($request->year_level, fn($q, $v) => $q->where('se.year_level', $v))
            ->when($request->shift_id, fn($q, $v) => $q->where('se.shift_id', $v))
            ->select([
                'se.id as enrollment_id',
                's.code',
                'ui.latin_first_name',
                'ui.latin_last_name',
                'ui.gender',
            ])
            ->get();

        // 4️⃣ all scores
        $scores = Score::whereIn('student_enrollment_id', $enrollments->pluck('enrollment_id'))
            ->where('semester_id', $request->semester_id)
            ->get()
            ->groupBy('student_enrollment_id');

        $scoreTypes = ScoreType::all()->keyBy('id');

        // 5️⃣ calculate
        $students = $enrollments->map(function ($e) use ($scores, $scoreTypes, $subjects) {
            $stScores = $scores->get($e->enrollment_id, collect());
            
            $row = [
                'code'   => $e->code,
                'name'   => "{$e->latin_last_name} {$e->latin_first_name}",
                'gender' => $e->gender == 'M' ? 'ប្រុស' : 'ស្រី',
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
                $grandTotal += $subTotal;
            }

            $row['total'] = round($grandTotal, 2);
            $row['avg']   = $subjectCount > 0 ? round($grandTotal / $subjectCount, 2) : 0;
            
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
}
