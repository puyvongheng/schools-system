<?php
namespace App\Http\Controllers\Educational\Score;
use App\Http\Controllers\Controller;
use App\Models\Educational\Score\{Score, ScoreType};
use App\Models\Educational\Structure\{Major, Subject};
use App\Models\Educational\Calendar\{AcademicYear, Semester};
use App\Models\Educational\Timetable\{StudyShift};
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Curriculum\CurriculumSubject;
use App\Models\Educational\timetable\{Timetable};
use Illuminate\Support\Facades\{Auth, DB};
use Illuminate\Http\Request;

use Inertia\Inertia;
class ScoreController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->all();
        $academicYears = AcademicYear::orderBy('name', 'desc')->get(['id', 'name', 'generations']);
        $selectedYearId = $request->academic_year_id ?? $academicYears->first()?->id;

        // Get subjects from Curriculum based on filters
        $subjects = collect();
        if ($request->academic_year_id && $request->major_degree_level_id) {
            $curriculumIds = \App\Models\Educational\Curriculum\Curriculum::where('academic_year_id', $request->academic_year_id)
                ->where('major_degree_level_id', $request->major_degree_level_id)
                ->when($request->semester_id, fn($q, $v) => $q->where('semester_id', $v))
                ->when($request->generation_id, fn($q, $v) => $q->where('generation_id', $v))
                ->when($request->year_level, fn($q, $lvl) => $q->where('year_level', $lvl))
                ->when($request->shift_id, fn($q, $id) => $q->where('shift_id', $id))
                ->pluck('id');

            $subjects = \App\Models\Educational\Curriculum\CurriculumSubject::whereIn('curriculum_id', $curriculumIds)
                ->with('subject')
                ->get()
                ->map(fn($cs) => [
                    'id' => $cs->subject_id,
                    'name' => ($cs->subject->name ?? 'Unknown') . ($cs->subject->code ? ' (' . $cs->subject->code . ')' : '')
                ])
                ->unique('id')
                ->values();
        }

        // Fallback to Timetable or Major subjects if curriculum subjects are empty
        if ($subjects->isEmpty()) {
            $subjectsQuery = Timetable::query()
                ->when($request->academic_year_id, fn($q, $v) => $q->where('academic_year_id', $v))
                ->when($request->semester_id, fn($q, $v) => $q->where('semester_id', $v))
                ->when($request->major_degree_level_id, fn($q, $v) => $q->where('major_degree_level_id', $v))
                ->when($request->year_level, fn($q, $v) => $q->where('year_level', $v))
                ->when($request->shift_id, fn($q, $v) => $q->where('shift_id', $v));

            $subjects = $subjectsQuery->with('subject:id,name,code')->get()->pluck('subject')->map(fn($s) => [
                'id' => $s->id,
                'name' => $s->name . ($s->code ? ' (' . $s->code . ')' : '')
            ])->unique('id')->filter()->values();

            if ($subjects->isEmpty() && $request->major_degree_level_id) {
                $mdl = \App\Models\Educational\Structure\MajorDegreeLevel::find($request->major_degree_level_id);
                $majorId = $mdl?->major_id;
                $subjects = $majorId ? Subject::where('major_id', $majorId)->get()->map(fn($s) => [
                    'id' => $s->id,
                    'name' => $s->name . ($s->code ? ' (' . $s->code . ')' : '')
                ]) : collect();
            }
        }


        $dropdowns = [
            'academicYears' => $academicYears,
            'semesters' => $selectedYearId ? Semester::where('academic_year_id', $selectedYearId)->get(['id', 'name']) : collect(),
            'generations' => $academicYears,
            'majors' => \App\Models\Educational\Structure\MajorDegreeLevel::with(['major:id,name', 'degreeLevel:id,name'])
                ->get()
                ->map(fn($mdl) => [
                    'id' => $mdl->id,
                    'name' => ($mdl->major->name ?? '') . ' (' . ($mdl->degreeLevel->name ?? '') . ')',
                ]),
            'subjects' => $subjects,
            'scoreTypes' => ScoreType::orderBy('id')->get(['id', 'name', 'max_score', 'min_score']),
            'shifts' => StudyShift::get(['id', 'name']),
        ];

        $students = [];

        if ($request->academic_year_id && $request->major_degree_level_id && $request->subject_id && $request->semester_id) {
            $enrollments = DB::table('student_enrollments as se')
                ->join('students as s', 's.id', '=', 'se.student_id')
                ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
                ->join('curriculums as c', 'c.id', '=', 'se.curriculum_id')
                ->where('c.academic_year_id', $request->academic_year_id)
                ->where('c.major_degree_level_id', $request->major_degree_level_id)
                ->when($request->generation_id, fn($q, $id) => $q->where('c.generation_id', $id))
                ->when($request->semester_id, fn($q, $id) => $q->where('c.semester_id', $id))
                ->when($request->year_level, fn($q, $lvl) => $q->where('c.year_level', $lvl))
                ->when($request->shift_id, fn($q, $id) => $q->where('c.shift_id', $id))
                ->when($request->search, function ($q, $search) {
                    $q->where(
                        fn($sub) =>
                        $sub->where('s.code', 'like', "%{$search}%")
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
                    'ui.dob',
                    'ui.gender',
                ])
                ->get()
                ->unique('student_id')
                ->values();

            if ($enrollments->isNotEmpty()) {
                $scores = Score::whereIn('student_enrollment_id', $enrollments->pluck('enrollment_id'))
                    ->where('subject_id', $request->subject_id)
                    ->where('semester_id', $request->semester_id)
                    ->get()
                    ->groupBy('student_enrollment_id');

                $students = $enrollments->map(function ($e) use ($scores, $dropdowns) {
                    $stScores = $scores->get($e->enrollment_id, collect());
                    $row = [
                        'id' => $e->student_id,
                        'enrollment_id' => $e->enrollment_id,
                        'dob' => $e->dob,
                        'gender' => $e->gender,
                        'code' => $e->code,
                        'latin_name' => "{$e->latin_last_name} {$e->latin_first_name}",
                        'khmer_name' => "{$e->last_name} {$e->first_name}",
                        'avatar' => $e->avatar,
                    ];

                    $total = 0;
                    foreach ($dropdowns['scoreTypes'] as $type) {
                        $val = $stScores->firstWhere('score_type_id', $type->id)?->score ?? 0;
                        $row["type_{$type->id}"] = [
                            'value' => $val,
                            'is_passing' => $val >= ($type->min_score ?? 0)
                        ];
                        $total += $val;
                    }

                    $row['total'] = round($total, 2);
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

        return Inertia::render('Educational/Score/Index', [
            'data' => $students,
            'dropdowns' => $dropdowns,
            'filters' => $filters,
            'score_types' => ScoreType::orderBy('id')->get(),
            'grade_settings' => \App\Models\Educational\Score\ScoreGradeSetting::where('academic_year_id', $selectedYearId)
                ->orderByDesc('min_score')
                ->get(),
        ]);
    }
    public function upsert(Request $request)
    {
        $data = $request->validate([
            'student_enrollment_id' => 'required|exists:student_enrollments,id',
            'subject_id' => 'required|exists:subjects,id',
            'score_type_id' => 'required|exists:score_types,id',
            'semester_id' => 'required|exists:semesters,id',
            'score' => 'nullable|numeric|min:0|max:100',
        ]);

        // CHECK: Financial Status check before entering scores
        $enrollment = StudentEnrollment::with('registration')->find($data['student_enrollment_id']);
        if ($enrollment && $enrollment->registration && $enrollment->registration->status == 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'មិនអាចបញ្ចូលពិន្ទុបានទេ! សិស្សមិនទាន់បានបង់ប្រាក់ចុះឈ្មោះសិក្សា (Pending) ❌'
            ], 403);
        }

        // 1. Check if Subject is actually part of the student's curriculum
        $curriculumSubject = CurriculumSubject::where('curriculum_id', $enrollment->curriculum_id)
            ->where('subject_id', $data['subject_id'])
            ->first();

        if (!$curriculumSubject) {
            return response()->json([
                'success' => false,
                'message' => 'មុខវិជ្ជានេះមិនស្ថិតក្នុងកម្មវិធីសិក្សារបស់សិស្សម្នាក់នេះទេ ❌'
            ], 403);
        }

        // 2. Teacher Authorization Check
        // If the current user is a teacher, check if they are assigned to this subject.
        $user = Auth::user();
        if ($user->teacher && $curriculumSubject->teacher_id != $user->teacher->id) {
            // Admins can bypass this
            if (!$user->hasRole('admin')) {
                return response()->json([
                    'success' => false,
                    'message' => 'អ្នកមិនមានសិទ្ធិបញ្ចូលពិន្ទុសម្រាប់មុខវិជ្ជានេះទេ ព្រោះអ្នកមិនមែនជាគ្រូបង្រៀនទទួលបន្ទុក ❌'
                ], 403);
            }
        }

        // 3. Max Score Check (based on ScoreType)
        $scoreType = ScoreType::find($data['score_type_id']);
        if ($scoreType && $data['score'] > $scoreType->max_score) {
            return response()->json([
                'success' => false,
                'message' => "ពិន្ទុដែលបញ្ចូល ({$data['score']}) គឺលើសពីពិន្ទុត្រុះកំណត់ ({$scoreType->max_score}) សម្រាប់ប្រភេទពិន្ទុនេះ ❌"
            ], 400);
        }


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
                'teacher_id' => Auth::user()->teacher_id ?? null,
                'created_by_id' => Auth::id(),
            ]
        );
        return response()->json(['success' => true]);
    }




    public function pdf(Request $request)
    {
        $filters = $request->only(['academic_year_id', 'generation_id', 'semester_id', 'major_degree_level_id', 'subject_id', 'year_level', 'shift_id', 'search']);

        // ២. ទាញយកទិន្នន័យចាំបាច់សម្រាប់ Header របាយការណ៍
        $major = \App\Models\Educational\Structure\MajorDegreeLevel::find($request->major_degree_level_id)?->major;
        $subject = Subject::find($request->subject_id);
        $semester = Semester::find($request->semester_id);
        $scoreTypes = ScoreType::orderBy('id')->get(['id', 'name', 'min_score', 'max_score']);
        $academicYear = AcademicYear::find($request->academic_year_id);
        $generation = AcademicYear::find($request->generation_id);
        $shift = StudyShift::find($request->shift_id);
        $teacher = Auth::user()?->teacher;

        // ៣. Query ទាញសិស្ស និងពិន្ទុ (ប្រើ Logic ដូចក្នុង index បេះបិទ)
        $enrollments = DB::table('student_enrollments as se')
            ->join('students as s', 's.id', '=', 'se.student_id')
            ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
            ->join('curriculums as c', 'c.id', '=', 'se.curriculum_id')
            ->join('major_degree_levels as mdl', 'mdl.id', '=', 'c.major_degree_level_id')
            ->where('c.academic_year_id', $request->academic_year_id)
            ->where('c.major_degree_level_id', $request->major_degree_level_id)
            ->when($request->generation_id, fn($q, $id) => $q->where('c.generation_id', $id))
            ->when($request->semester_id, fn($q, $id) => $q->where('c.semester_id', $id))
            ->when($request->year_level, fn($q, $lvl) => $q->where('c.year_level', $lvl))
            ->select(['se.id as enrollment_id', 's.id as student_id', 's.code', 'ui.latin_first_name', 'ui.latin_last_name', 'ui.gender', 'ui.dob'])
            ->get()
            ->unique('student_id')
            ->values();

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
                'dob' => $e->dob,
            ];

            $total = 0;
            foreach ($scoreTypes as $type) {
                $val = $stScores->firstWhere('score_type_id', $type->id)?->score ?? 0;
                $row["type_{$type->id}"] = $val;
                $total += $val;
            }
            $row['total'] = round($total, 2);
            return $row;
        })->sortByDesc('total')->values();

        // គណនា Rank
        $rank = 0;
        $last = null;
        $students = $students->map(function ($row, $i) use (&$rank, &$last, $request) {
            if ($row['total'] !== $last)
                $rank = $i + 1;
            $row['rank'] = $rank;
            $last = $row['total'];

            // Resolve Grade
            $gradeObj = \App\Models\Educational\Score\ScoreGradeSetting::resolveGrade($row['total'], (int) $request->academic_year_id);
            $row['grade'] = $gradeObj->grade ?? '—';

            return $row;
        });

        // ៤. បង្កើត PDF ជាមួយ mPDF
        $html = view('Educational.pdf.scores', [
            'students' => $students,

            'teacher' => $teacher,

            'major' => $major,
            'subject' => $subject,
            'semester' => $semester,
            'academicYear' => $academicYear,
            'generation' => $generation,
            'shift' => $shift,
            'yearLevel' => $request->year_level,
            'scoreTypes' => $scoreTypes,
            'date' => now()->format('d/m/Y'),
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


    public function certificatePdf(Request $request)
    {
        $enrollmentId = $request->enrollment_id;
        $semester_id = $request->semester_id;
        $rank = $request->rank;

        // ── Student / enrollment info ──────────────────────────────
        $e = DB::table('student_enrollments as se')
            ->join('students as s', 's.id', '=', 'se.student_id')
            ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
            ->join('curriculums as c', 'c.id', '=', 'se.curriculum_id')
            ->join('major_degree_levels as mdl', 'mdl.id', '=', 'c.major_degree_level_id')
            ->join('academic_years as ay', 'ay.id', '=', 'c.academic_year_id')
            ->join('majors as m', 'm.id', '=', 'mdl.major_id')
            ->where('se.id', $enrollmentId)
            ->select([
                'se.id',
                'c.academic_year_id',
                'ui.latin_first_name',
                'ui.latin_last_name',
                'ui.gender',
                'ui.avatar',
                'ay.name as academic_year',
                'm.name as major',
                'c.year_level',
            ])
            ->first();

        if (!$e)
            return abort(404);

        $semester = \App\Models\Educational\Calendar\Semester::find($semester_id);

        // ── Simple sum score per subject ───────────────────────────
        $scoreData = DB::table('scores as sc')
            ->where('sc.student_enrollment_id', $enrollmentId)
            ->where('sc.semester_id', $semester_id)
            ->select([
                'sc.subject_id',
                DB::raw('SUM(sc.score) as total_score'),
            ])
            ->groupBy('sc.subject_id')
            ->get();

        $totalScore = $scoreData->sum('total_score');
        $subjectCount = $scoreData->count();
        $avgScore = $subjectCount > 0 ? round($totalScore / $subjectCount, 2) : 0;

        // ── Resolve grade from ScoreGradeSetting ───────────────────
        $gradeInfo = \App\Models\Educational\Score\ScoreGradeSetting::resolveGrade(
            $avgScore,
            (int) $e->academic_year_id
        );

        $gpa = $gradeInfo ? (float) $gradeInfo->grade_point : round(($avgScore / 100) * 4, 2);
        $grade = $gradeInfo?->grade ?? '—';
        $description = $gradeInfo?->description ?? '—';
        $isPassing = $gradeInfo?->is_passing ?? ($avgScore >= 50);

        // ── Render & output PDF ────────────────────────────────────
        $html = view('Educational.pdf.certificate', [
            'student' => $e,
            'semester' => $semester,
            'rank' => (int) $rank,
            'totalScore' => round($totalScore, 2),
            'avgScore' => $avgScore,
            'gpa' => round($gpa, 2),
            'grade' => $grade,
            'description' => $description,
            'isPassing' => $isPassing,
            'date' => now()->format('d/m/Y'),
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
                'muol' => ['R' => 'KHMMOOL.TTF', 'useOTL' => 0xFF],
            ],
        ]);

        $mpdf->WriteHTML($html);
        return $mpdf->Output('certificate.pdf', 'I');
    }
}
