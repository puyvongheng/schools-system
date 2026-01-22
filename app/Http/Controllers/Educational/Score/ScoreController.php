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

    public function index(Request $request)
    {
        // 1. FILTERS: ប្រមូលផ្តុំលក្ខខណ្ឌស្វែងរក
        $filters = $request->only(['academic_year_id', 'semester_id', 'major_id', 'subject_id', 'search']);

        // 2. DROPDOWNS: ទាញយកជម្រើសសម្រាប់ UI
        $academicYears = AcademicYear::orderBy('name', 'desc')->get(['id', 'name']);

        // 🚀 Dynamic Semesters ផ្អែកលើឆ្នាំសិក្សាដែលបានរើស
        $selectedYearId = $request->academic_year_id ?? ($academicYears->first()->id ?? null);
        $semesters = $selectedYearId
            ? Semester::where('academic_year_id', $selectedYearId)->get(['id', 'name', 'academic_year_id'])
            : collect();

        $dropdowns = [
            'academicYears' => $academicYears,
            'semesters'     => $semesters,
            'majors'        => Major::get(['id', 'name']),
            'subjects'      => Subject::get(['id', 'name']),
            'scoreTypes'    => ScoreType::orderBy('id')->get(['id', 'name', 'max_score', 'weight']),
        ];

        // 3. DATA: ទាញយកបញ្ជីសិស្ស និងពិន្ទុ (ឆែកលក្ខខណ្ឌចាំបាច់ជាមុន)
        $students = [];
        if ($request->academic_year_id && $request->major_id) {

            // ទាញយក Enrollments
            $enrollments = DB::table('student_enrollments as se')
                ->join('students as s', 's.id', '=', 'se.student_id')
                ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
                ->where('se.academic_year_id', $request->academic_year_id)
                ->where('se.major_id', $request->major_id)
                ->when($request->search, function ($q, $search) {
                    $q->where(fn($sub) => $sub->where('s.code', 'like', "%{$search}%")
                        ->orWhere('ui.latin_first_name', 'like', "%{$search}%")
                        ->orWhere('ui.latin_last_name', 'like', "%{$search}%"));
                })
                ->select(['se.id as enrollment_id', 's.code', 'ui.latin_first_name', 'ui.latin_last_name', 'ui.gender', 'ui.avatar'])
                ->get();

            if ($enrollments->isNotEmpty()) {
                // ទាញយក Scores ក្នុង Query តែមួយ
                $scores = Score::whereIn('student_enrollment_id', $enrollments->pluck('enrollment_id'))
                    ->when($request->subject_id, fn($q, $id) => $q->where('subject_id', $id))
                    ->when($request->semester_id, fn($q, $id) => $q->where('semester_id', $id))
                    ->get()
                    ->groupBy('student_enrollment_id');

                // រៀបចំ Rows និងគណនាចំណាត់ថ្នាក់
                $students = $enrollments->map(function ($e) use ($scores, $dropdowns) {
                    $stScores = $scores->get($e->enrollment_id, collect());
                    $row = [
                        'enrollment_id' => $e->enrollment_id,
                        'code'          => $e->code,
                        'name'          => "{$e->latin_last_name} {$e->latin_first_name}",
                        'gender'        => $e->gender,
                        'avatar'        => $e->avatar,
                    ];

                    $total = 0;
                    foreach ($dropdowns['scoreTypes'] as $type) {
                        $scoreVal = $stScores->firstWhere('score_type_id', $type->id)?->score;
                        $row["type_{$type->id}"] = ['value' => $scoreVal];
                        $total += (float)$scoreVal;
                    }
                    $row['total'] = $total;
                    return $row;
                })->sortByDesc('total')->values();

                // គណនា Rank
                $rank = 0;
                $lastScore = null;
                $students = $students->map(function ($row, $index) use (&$rank, &$lastScore) {
                    if ($row['total'] !== $lastScore) $rank = $index + 1;
                    $row['rank'] = $rank;
                    $lastScore = $row['total'];
                    return $row;
                });
            }
        }

        return Inertia::render('Educational/Score/Index', [
            'data'      => $students,
            'dropdowns' => $dropdowns,
            'filters'   => $filters,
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
