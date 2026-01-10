<?php

namespace App\Http\Controllers\Educational\Score;

use App\Http\Controllers\Controller;
use App\Models\Educational\Score\Score;
use App\Models\Educational\Score\ScoreType;
use App\Models\Educational\Major;
use App\Models\Educational\Subject;
use App\Models\Educational\AcademicYear;
use App\Models\Educational\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Illuminate\Support\Facades\Cache;


class ScoreController extends Controller
{
    /**
     * INDEX – Optimized & Scalable
     */
    public function index(Request $request)
    {
        $filters = $request->only([
            'academic_year_id',
            'semester_id',
            'major_id',
            'subject_id',
            'search',
        ]);

        /* ================= DROPDOWNS ================= */
        $academicYears = AcademicYear::orderBy('name', 'desc')->get(['id', 'name']);
        $semesters     = Semester::get(['id', 'name']);
        $majors        = Major::get(['id', 'name']);
        $subjects      = Subject::get(['id', 'name']);
        $scoreTypes    = ScoreType::orderBy('id')->get();



        if (!$request->academic_year_id || !$request->major_id) {
            return Inertia::render('Educational/Score/Index', [
                'students' => [],
                'academicYears' => $academicYears,
                'semesters' => $semesters,
                'majors' => $majors,
                'subjects' => $subjects,
                'scoreTypes' => $scoreTypes,
                'filters' => $filters,
            ]);
        }

        /* ================= ENROLLMENTS ================= */
        $enrollments = DB::table('student_enrollments as se')
            ->join('students as s', 's.id', '=', 'se.student_id')
            ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
            ->where('se.academic_year_id', $request->academic_year_id)
            ->where('se.major_id', $request->major_id)
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($sub) use ($request) {
                $sub->where('s.code', 'like', "%{$request->search}%")
                    ->orWhere('ui.latin_first_name', 'like', "%{$request->search}%")
                    ->orWhere('ui.latin_last_name', 'like', "%{$request->search}%");
                });
            })
            ->select([
                'se.id as enrollment_id',
                's.code',
                'ui.latin_first_name',
                'ui.latin_last_name',
                'ui.gender',
                'ui.avatar',
            ])
            ->get();

        if ($enrollments->isEmpty()) {
            return Inertia::render('Educational/Score/Index', [
                'students' => [],
                'academicYears' => $academicYears,
                'semesters' => $semesters,
                'majors' => $majors,
                'subjects' => $subjects,
                'scoreTypes' => $scoreTypes,
                'filters' => $filters,
            ]);
        }

        $enrollmentIds = $enrollments->pluck('enrollment_id');

        /* ================= SCORES (ONE QUERY) ================= */
        $scores = Score::whereIn('student_enrollment_id', $enrollmentIds)
            ->when(
                $request->semester_id,
                fn($q) =>
                $q->where('semester_id', $request->semester_id)
            )
            ->when(
                $request->subject_id,
                fn($q) =>
                $q->where('subject_id', $request->subject_id)
            )
            ->get()
            ->groupBy('student_enrollment_id');

        /* ================= BUILD ROWS ================= */
        $rows = $enrollments->map(function ($e) use ($scores, $scoreTypes) {
            $studentScores = $scores->get($e->enrollment_id, collect());

            $row = [
                'enrollment_id' => $e->enrollment_id,
                'code' => $e->code,
                'name' => "{$e->latin_last_name} {$e->latin_first_name}",
                'gender' => $e->gender,
                'avatar' => $e->avatar,
            ];

            $total = 0;

            foreach ($scoreTypes as $type) {
                $record = $studentScores->firstWhere('score_type_id', $type->id);
                $value = $record?->score;

                $row["type_{$type->id}"] = [
                    'score_id' => $record?->id,
                    'value' => $value,
                ];

                $total += (float) ($value ?? 0);
            }

            $row['total'] = $total;
            return $row;
        });

        /* ================= RANKING ================= */
        $sorted = $rows->sortByDesc('total')->values();

        $rank = 0;
        $lastScore = null;

        $final = $sorted->map(function ($row, $index) use (&$rank, &$lastScore) {
            if ($row['total'] !== $lastScore) {
                $rank = $index + 1;
            }
            $row['rank'] = $rank;
            $lastScore = $row['total'];
            return $row;
        });

        return Inertia::render('Educational/Score/Index', [
            'students' => $final,
            'academicYears' => $academicYears,
            'semesters' => $semesters,
            'majors' => $majors,
            'subjects' => $subjects,
            'scoreTypes' => $scoreTypes,
            'filters' => $filters,
        ]);
    }

    /**
     * UPSERT – Fast & Safe
     */
    public function upsert(Request $request)
    {
        $data = $request->validate([
            'student_enrollment_id' => 'required|exists:student_enrollments,id',
            'subject_id' => 'required|exists:subjects,id',
            'score_type_id' => 'required|exists:score_types,id',
            'semester_id' => 'nullable|exists:semesters,id',
            'score' => 'nullable|numeric|min:0|max:100',
        ]);

        $score = Score::updateOrCreate(
            [
                'student_enrollment_id' => $data['student_enrollment_id'],
                'subject_id' => $data['subject_id'],
                'score_type_id' => $data['score_type_id'],
                'retake_attempt' => 1,
            ],
            [
                'semester_id' => $data['semester_id'],
                'score' => $data['score'],
                'teacher_id' => Auth::user()->teacher_id ?? null,
                'created_by_id' => Auth::id(),
            ]
        );

        return response()->json([
            'success' => true,
            'score_id' => $score->id,
            'value' => $score->score,
        ]);
    }
}
