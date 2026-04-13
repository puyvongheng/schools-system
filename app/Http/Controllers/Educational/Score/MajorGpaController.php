<?php

namespace App\Http\Controllers\Educational\Score;

use App\Http\Controllers\Controller;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Score\{Score,ScoreType};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MajorGpaController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['academic_year_id', 'generation_id', 'major_id']);

        $academicYears = AcademicYear::orderBy('name', 'desc')->get(['id', 'name']);
        $majors = Major::get(['id', 'name']);

        $rows = [];

        if ($request->academic_year_id && $request->major_id) {
            $scoreTypes = ScoreType::all()->keyBy('id');

            // 1. ទាញយក Enrollments
            $enrollments = DB::table('student_enrollments as se')
                ->join('students as s', 's.id', '=', 'se.student_id')
                ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
                ->join('curriculums as c', 'c.id', '=', 'se.curriculum_id')
                ->join('major_degree_levels as mdl', 'mdl.id', '=', 'c.major_degree_level_id')
                ->where('c.academic_year_id', $request->academic_year_id)
                ->where('mdl.major_id', $request->major_id)
                ->when($request->generation_id, fn($q, $gen) => $q->where('c.generation_id', $gen))
                ->select([
                    'se.id as enrollment_id',
                    'c.year_level',
                    's.code',
                    'ui.latin_first_name',
                    'ui.latin_last_name',
                ])
                ->get();

            if ($enrollments->isNotEmpty()) {
                // 2. ទាញយក Scores
                $scores = Score::whereIn('student_enrollment_id', $enrollments->pluck('enrollment_id'))
                    ->get()
                    ->groupBy('student_enrollment_id');

                // 3. រៀបចំទិន្នន័យ Group តាម Year Level
                $grouped = $enrollments->groupBy('year_level');

                foreach ($grouped as $year => $studentsInYear) {
                    $studentList = [];
                    $yearTotalScores = [];

                    foreach ($studentsInYear as $st) {
                        $stScores = $scores->get($st->enrollment_id, collect());

                        // គណនាពិន្ទុ Weighted សម្រាប់សិស្សម្នាក់ៗ
                        $totalWeighted = 0;
                        foreach ($stScores as $sc) {
                            $weight = $scoreTypes[$sc->score_type_id]->weight ?? 0;
                            $totalWeighted += $sc->score * ($weight / 100);
                        }

                        $finalScore = round($totalWeighted, 2);
                        if ($finalScore > 0) $yearTotalScores[] = $finalScore;

                        $studentList[] = [
                            'code'  => $st->code,
                            'name'  => "{$st->latin_last_name} {$st->latin_first_name}",
                            'total' => $finalScore,
                        ];
                    }

                    $avg = count($yearTotalScores) > 0
                        ? round(array_sum($yearTotalScores) / count($yearTotalScores), 2)
                        : 0;

                    $rows[] = [
                        'year_level' => (int)$year,
                        'avg_score'  => $avg,
                        'gpa'        => $this->calculateGpa($avg),
                        'students'   => $studentList, // បញ្ជីសិស្សសម្រាប់ Expand
                    ];
                }

                // តម្រៀបតាមឆ្នាំទី ១, ២, ៣...
                usort($rows, fn($a, $b) => $a['year_level'] <=> $b['year_level']);
            }
        }

        return Inertia::render('Educational/Score/MajorGpa/Index', [
            'data'      => $rows,
            'dropdowns' => [
                'academicYears' => $academicYears,
                'majors'        => $majors,
            ],
            'filters'   => $filters,
        ]);
    }

    private function calculateGpa(float $score): float
    {
        return match (true) {
            $score >= 85 => 4.0,
            $score >= 80 => 3.5,
            $score >= 70 => 3.0,
            $score >= 60 => 2.0,
            $score >= 50 => 1.5,
            default      => 0.0,
        };
    }
}
