<?php

namespace App\Http\Controllers\Educational\Score;

use App\Http\Controllers\Controller;
use App\Jobs\SendNotification;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Curriculum\CurriculumSubject;
use App\Models\Educational\Score\Score;
use App\Models\Educational\Score\ScoreGradeSetting;
use App\Models\Educational\Score\ScoreType;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Timetable\StudyShift;
use App\Services\Notification\NotificationService;
use App\Services\PdfService;
use App\Traits\HasAcademicPeriodFilters;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ScoreController extends Controller implements HasMiddleware
{
    use HasAcademicPeriodFilters;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:scores.scores.view', only: ['index', 'pdf', 'excel', 'certificatePdf', 'importPreview']),
            new Middleware('permission:scores.scores.create', only: ['upsert', 'importFinal']),
        ];
    }

    public function index(Request $request)
    {
        $request = $this->setDefaultAcademicPeriodFilters($request);
        $filters = $request->all();
        $academicYears = AcademicYear::orderBy('name', 'desc')->get(['id', 'name', 'generations']);
        $selectedYearId = $request->academic_year_id ?? $request->academic_years_id ?? $academicYears->first()?->id;

        // Get subjects from Curriculum based on filters
        $subjects = collect();

        $curriculumQuery = Curriculum::query();
        $hasCurriculumFilter = false;

        if ($request->academic_year_id || $request->academic_years_id) {
            $curriculumQuery->where('academic_year_id', $request->academic_year_id ?? $request->academic_years_id);
            $hasCurriculumFilter = true;
        }
        if ($request->major_degree_level_id) {
            $curriculumQuery->where('major_degree_level_id', $request->major_degree_level_id);
            $hasCurriculumFilter = true;
        }
        if ($request->semester_id) {
            $curriculumQuery->where('semester_id', $request->semester_id);
            $hasCurriculumFilter = true;
        }
        if ($request->generation_id) {
            $curriculumQuery->where('generation_id', $request->generation_id);
            $hasCurriculumFilter = true;
        }
        if ($request->year_level) {
            $curriculumQuery->where('year_level', $request->year_level);
            $hasCurriculumFilter = true;
        }
        if ($request->shift_id) {
            $curriculumQuery->where('shift_id', $request->shift_id);
            $hasCurriculumFilter = true;
        }

        if ($hasCurriculumFilter) {
            $curriculumIds = $curriculumQuery->pluck('id');
            if ($curriculumIds->isNotEmpty()) {
                $subjects = CurriculumSubject::whereIn('curriculum_id', $curriculumIds)
                    ->with('subject')
                    ->get()
                    ->map(fn($cs) => [
                        'id' => $cs->subject_id,
                        'name' => ($cs->subject->name ?? 'Unknown') . ($cs->subject->code ? ' (' . $cs->subject->code . ')' : ''),
                    ])
                    ->unique('id')
                    ->values();
            }
        }

        // Fallback to Major subjects ONLY if no curriculum filters are applied or no subjects found in curriculum
        if ($subjects->isEmpty()) {
            if ($request->major_degree_level_id) {
                $subjects = CurriculumSubject::whereHas('curriculum', function ($q) use ($request) {
                    $q->where('major_degree_level_id', $request->major_degree_level_id);
                })
                    ->with('subject')
                    ->get()
                    ->pluck('subject')
                    ->filter()
                    ->unique('id')
                    ->map(fn($s) => [
                        'id' => $s->id,
                        'name' => $s->name . ($s->code ? ' (' . $s->code . ')' : ''),
                    ])
                    ->values();

                if ($subjects->isEmpty()) {
                    $mdl = MajorDegreeLevel::with('major.department')->find($request->major_degree_level_id);
                    $facultyId = $mdl?->major?->department?->faculty_id;
                    if ($facultyId) {
                        $subjects = Subject::where('faculty_id', $facultyId)->get()->map(fn($s) => [
                            'id' => $s->id,
                            'name' => $s->name . ($s->code ? ' (' . $s->code . ')' : ''),
                        ]);
                    }
                }
            }
        }

        $user = Auth::user();

        if ($user->hasRole(['admin', 'Admin', 'Super-Admin'])) {
            $majorsData = MajorDegreeLevel::with(['major:id,name', 'degreeLevel:id,name'])->get();
        } else {
            $teacherId = $user->teacher->id ?? null;
            $majorsData = $teacherId
                ? MajorDegreeLevel::getMyMajorDegreeLevel($teacherId)
                : collect();
        }
        $majorsMapped = $majorsData->map(fn($mdl) => [
            'id' => $mdl->id,
            'name' => ($mdl->major->name ?? '') . ' (' . ($mdl->degreeLevel->name ?? '') . ')',
        ]);

        $dropdowns = [
            'academicYears' => $academicYears,
            'semesters' => $selectedYearId ? Semester::where('academic_year_id', $selectedYearId)->get(['id', 'name']) : collect(),
            'generations' => $academicYears,
            'majors' => $majorsMapped,
            'subjects' => $subjects,
            'scoreTypes' => ScoreType::orderBy('id')->get(['id', 'name', 'max_score', 'min_score']),
            'shifts' => StudyShift::get(['id', 'name']),
        ];

        $students = [];

        $students = [];

        $ayId = $request->academic_year_id ?? $request->academic_years_id;
        if ($ayId && $request->major_degree_level_id && $request->subject_id && $request->semester_id) {
            $filters = $request->all();
            $filters['academic_year_id'] = $ayId;
            $students = Score::getRanking($filters, $dropdowns['scoreTypes']);
        }

        $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'score')
            ->with('causer')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn($a) => [
                'id' => $a->id,
                'description' => $a->description,
                'event' => $a->event,

                'causer_id' => $a->causer_id,
                'causer_type' => class_basename($a->causer_type),
                'causer_name' => $a->causer ? ($a->causer->userInformation?->full_name ?? $a->causer->name) : 'System',
                'causer_avatar' => $a->causer?->userInformation?->avatar,

                'properties' => $a->properties,
                'created_at' => $a->created_at?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Educational/Score/Index', [
            'data' => $students,
            'dropdowns' => $dropdowns,
            'filters' => $filters,
            'activities' => $activities,
            'score_types' => ScoreType::orderBy('id')->get(),
            'grade_settings' => ScoreGradeSetting::orderByDesc('min_score')
                ->get(),
        ]);
    }

    public function upsert(Request $request)
    {
        try {
            $data = $request->validate([
                'student_enrollment_id' => 'required|exists:student_enrollments,id',
                'subject_id' => 'required|exists:subjects,id',
                'score_type_id' => 'required|exists:score_types,id',
                'semester_id' => 'required|exists:academic_semesters,id',
                'score' => 'nullable|numeric|min:0|max:100',
            ]);

            // CHECK: Financial Status check before entering scores
            $enrollment = StudentEnrollment::find($data['student_enrollment_id']);

            // 1. Check if Subject is actually part of the student's curriculum
            $curriculumSubject = CurriculumSubject::where('curriculum_id', $enrollment->curriculum_id)
                ->where('subject_id', $data['subject_id'])
                ->first();

            if (!$curriculumSubject) {
                Log::warning('Score Upsert Forbidden: Subject not in Curriculum', [
                    'curriculum_id' => $enrollment->curriculum_id,
                    'subject_id' => $data['subject_id'],
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'មុខវិជ្ជានេះមិនស្ថិតក្នុងកម្មវិធីសិក្សារបស់សិស្សម្នាក់នេះទេ ❌',
                ], 403);
            }

            // 2. Teacher Authorization Check
            // If the current user is a teacher, check if they are assigned to this subject.
            $user = Auth::user();
            if ($user->teacher && $curriculumSubject->teacher_id != $user->teacher->id) {
                // Admins can bypass this
                if (!$user->hasRole('admin')) {
                    Log::warning('Score Upsert Forbidden: Teacher Not Authorized', [
                        'teacher_id' => $user->teacher->id,
                        'assigned_teacher_id' => $curriculumSubject->teacher_id,
                    ]);

                    return response()->json([
                        'success' => false,
                        'message' => 'អ្នកមិនមានសិទ្ធិបញ្ចូលពិន្ទុសម្រាប់មុខវិជ្ជានេះទេ ព្រោះអ្នកមិនមែនជាគ្រូបង្រៀនទទួលបន្ទុក ❌',
                    ], 403);
                }
            }

            // 3. Max Score Check (based on ScoreType)
            $scoreType = ScoreType::find($data['score_type_id']);
            if ($scoreType && $data['score'] > $scoreType->max_score) {
                return response()->json([
                    'success' => false,
                    'message' => "ពិន្ទុដែលបញ្ចូល ({$data['score']}) គឺលើសពីពិន្ទុត្រុះកំណត់ ({$scoreType->max_score}) សម្រាប់ប្រភេទពិន្ទុនេះ ❌",
                ], 400);
            }

            $scoreModel = Score::where([
                'student_enrollment_id' => $data['student_enrollment_id'],
                'subject_id' => $data['subject_id'],
                'score_type_id' => $data['score_type_id'],
            ])->first();

            if (!$scoreModel) {
                $scoreModel = new Score();
                $scoreModel->student_enrollment_id = $data['student_enrollment_id'];
                $scoreModel->subject_id = $data['subject_id'];
                $scoreModel->score_type_id = $data['score_type_id'];
            }

            $scoreModel->score = $data['score'];
            $scoreModel->teacher_id = Auth::user()->teacher_id ?? null;
            $scoreModel->created_by_id = Auth::id();
            $scoreModel->save();

            // 4. Notify Student (Background Jobs)
            $enrollment->load(['student.userInformation.user']);
            $studentUser = $enrollment->student->userInformation->user ?? null;

            if ($studentUser) {
                $subject = Subject::find($data['subject_id']);
                $scoreType = ScoreType::find($data['score_type_id']);
                $subjectName = $subject->name ?? 'មុខវិជ្ជា';
                $typeName = $scoreType->name ?? 'ប្រភេទពិន្ទុ';
                $scoreValue = $data['score'] ?? 0;


                // In-App Notification (via Queue)
                if ($studentUser->notify_system) {
                    SendNotification::dispatch(
                        NotificationService::toUser($studentUser->id)
                            ->title('ជូនដំណឹងអំពីពិន្ទុ')
                            ->subtitle($subjectName)
                            ->message("ពិន្ទុសម្រាប់ $typeName ត្រូវបានបញ្ចូល៖ $scoreValue")
                            ->category('score_update')
                            ->url('/myTranscript')
                    );
                }
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('Score Upsert Error: ' . $e->getMessage(), [
                'request' => $request->all(),
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'មានបញ្ហាបច្ចេកទេសក្នុងការរក្សាទុកពិន្ទុ។ សូមព្យាយាមម្តងទៀត ឬទាក់ទងអ្នកបច្ចេកទេស។',
            ], 500);
        }
    }

    public function pdf(Request $request)
    {
        $filters = $request->only(['academic_year_id', 'generation_id', 'semester_id', 'major_degree_level_id', 'subject_id', 'year_level', 'shift_id', 'search']);
        $periodId = $request->semester_id;

        // ២. ទាញយកទិន្នន័យចាំបាច់សម្រាប់ Header របាយការណ៍
        $major = MajorDegreeLevel::find($request->major_degree_level_id)?->major;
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
            if ($row['total'] !== $last) {
                $rank = $i + 1;
            }
            $row['rank'] = $rank;
            $last = $row['total'];

            // Resolve Grade
            $gradeObj = ScoreGradeSetting::resolveGrade($row['total'], (int) $request->academic_year_id);
            $row['grade'] = $gradeObj->grade ?? '—';

            return $row;
        });

        // ៤. បង្កើត PDF ជាមួយ mPDF
        $html = view('Educational.pdf.Score.scores', [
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
        $mpdf = PdfService::createMpdf([
            'format' => 'A4-L',
        ]);

        $mpdf->dpi = 300;

        $mpdf->SetFontSize(12);

        // $mpdf->SetFooter('ទំព័រ {PAGENO} នៃ {nbpg} || កាលបរិច្ឆេទ៖ {DATE j-m-Y}');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('student_scores.pdf', 'I');
    }

    public function excel(Request $request)
    {
        $filters = $request->only(['academic_year_id', 'generation_id', 'semester_id', 'major_degree_level_id', 'subject_id', 'year_level', 'shift_id', 'search']);

        $major = MajorDegreeLevel::find($request->major_degree_level_id)?->major;
        $subject = Subject::find($request->subject_id);
        $semester = Semester::find($request->semester_id);
        $scoreTypes = ScoreType::orderBy('id')->get(['id', 'name', 'min_score', 'max_score']);
        $academicYear = AcademicYear::find($request->academic_year_id);
        $generation = AcademicYear::find($request->generation_id);
        $shift = StudyShift::find($request->shift_id);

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

        $rank = 0;
        $last = null;
        $students = $students->map(function ($row, $i) use (&$rank, &$last, $request) {
            if ($row['total'] !== $last) {
                $rank = $i + 1;
            }
            $row['rank'] = $rank;
            $last = $row['total'];

            $gradeObj = ScoreGradeSetting::resolveGrade($row['total'], (int) $request->academic_year_id);
            $row['grade'] = $gradeObj->grade ?? '—';

            return $row;
        });

        $export = new \App\Exports\ScoreExport(
            $students,
            $major,
            $subject,
            $semester,
            $academicYear,
            $generation,
            $shift,
            $request->year_level,
            $scoreTypes,
            now()->format('d/m/Y')
        );

        return \Maatwebsite\Excel\Facades\Excel::download($export, 'student_scores_' . now()->format('Y-m-d_H-i-s') . '.xlsx');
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

        if (!$e) {
            return abort(404);
        }

        $semester = Semester::find($semester_id);

        // ── Calculate Academic Performance using model helpers ─────
        $avgScore = Score::calculateSemesterAverage($enrollmentId, $semester_id);

        // We still need total for the certificate display
        $totalScore = DB::table('scores')
            ->where('student_enrollment_id', $enrollmentId)
            ->sum('score');

        // ── Resolve grade from ScoreGradeSetting ───────────────────
        $gradeInfo = ScoreGradeSetting::resolveGrade(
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

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-L',
            'margin_left' => 0,
            'margin_right' => 0,
            'margin_top' => 0,
            'margin_bottom' => 0,
        ]);

        $mpdf->WriteHTML($html);

        return $mpdf->Output('certificate.pdf', 'I');
    }

    public function importPreview(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
            'academic_year_id' => 'required',
            'semester_id' => 'required',
            'major_degree_level_id' => 'required',
            'subject_id' => 'required',
        ]);

        try {
            $array = \Maatwebsite\Excel\Facades\Excel::toArray(
                new class implements \Maatwebsite\Excel\Concerns\ToArray {
                public function array(array $array)
                {
                }
                },
                $request->file('file')
            );

            $sheet = $array[0] ?? [];
            if (count($sheet) < 8) {
                return response()->json([
                    'success' => false,
                    'message' => 'ទម្រង់ឯកសារមិនត្រឹមត្រូវ ឬគ្មានទិន្នន័យសិស្សឡើយ (Invalid sheet format).',
                ], 400);
            }

            $headerRow = $sheet[6] ?? [];
            $scoreTypes = ScoreType::orderBy('id')->get();
            $mappedColumns = []; // [columnIndex => ScoreType]

            $clean = function (?string $str) {
                if ($str === null)
                    return '';
                $normalized = preg_replace('/[\s\x{200B}\x{200C}\x{200D}\x{FEFF}]+/u', '', $str);
                return mb_strtolower($normalized, 'UTF-8');
            };

            for ($colIdx = 5; $colIdx < count($headerRow); $colIdx++) {
                $cellVal = trim($headerRow[$colIdx] ?? '');
                if (!$cellVal)
                    continue;

                $cleanVal = $clean($cellVal);
                if (in_array($cleanVal, ['សរុប', 'total', 'និទ្ទេស', 'grade', 'ចំណាត់ថ្នាក់', 'rank'])) {
                    break;
                }

                $typeName = explode('(', $cellVal)[0];
                $cleanTypeName = $clean($typeName);

                $matchedType = $scoreTypes->first(fn($st) => $clean($st->name) === $cleanTypeName);
                if ($matchedType) {
                    $mappedColumns[$colIdx] = $matchedType;
                }
            }

            if (empty($mappedColumns)) {
                return response()->json([
                    'success' => false,
                    'message' => 'រកមិនឃើញប្រភេទពិន្ទុសម្រាប់ការនាំចូលឡើយ (No score type columns matched).',
                ], 400);
            }

            $previewRows = [];
            $studentRows = array_slice($sheet, 7);

            foreach ($studentRows as $row) {
                $code = trim($row[1] ?? ''); // Column B (index 1) is Student Code
                if (!$code)
                    continue;

                $enrollment = DB::table('student_enrollments as se')
                    ->join('students as s', 's.id', '=', 'se.student_id')
                    ->join('user_information as ui', 'ui.id', '=', 's.user_information_id')
                    ->join('curriculums as c', 'c.id', '=', 'se.curriculum_id')
                    ->where('s.code', $code)
                    ->where('c.academic_year_id', $request->academic_year_id)
                    ->where('c.major_degree_level_id', $request->major_degree_level_id)
                    ->when($request->generation_id, fn($q, $id) => $q->where('c.generation_id', $id))
                    ->when($request->semester_id, fn($q, $id) => $q->where('c.semester_id', $id))
                    ->when($request->year_level, fn($q, $lvl) => $q->where('c.year_level', $lvl))
                    ->select(['se.id as enrollment_id', 'ui.first_name', 'ui.last_name', 'ui.latin_first_name', 'ui.latin_last_name', 'ui.gender'])
                    ->first();

                if (!$enrollment) {
                    continue;
                }

                $existingScores = Score::where('student_enrollment_id', $enrollment->enrollment_id)
                    ->where('subject_id', $request->subject_id)
                    ->get();

                $scoresData = [];
                $isValidRow = true;
                $rowErrors = [];

                foreach ($mappedColumns as $colIdx => $scoreType) {
                    $newScoreVal = $row[$colIdx] ?? null;
                    $newScore = ($newScoreVal !== null && $newScoreVal !== '') ? (float) $newScoreVal : null;

                    $oldScoreRecord = $existingScores->firstWhere('score_type_id', $scoreType->id);
                    $oldScore = $oldScoreRecord ? (float) $oldScoreRecord->score : null;

                    $error = null;
                    if ($newScore !== null) {
                        if (!is_numeric($newScoreVal) || $newScore < 0) {
                            $error = "ពិន្ទុត្រូវតែជាលេខវិជ្ជមាន";
                            $isValidRow = false;
                        } elseif ($newScore > $scoreType->max_score) {
                            $error = "ពិន្ទុលើសកំណត់ (អតិបរមា: {$scoreType->max_score})";
                            $isValidRow = false;
                        }
                    }

                    if ($error) {
                        $rowErrors[] = "{$scoreType->name}: {$error}";
                    }

                    $diff = 0;
                    if ($newScore !== null) {
                        $diff = $newScore - ($oldScore ?? 0);
                    }

                    $scoresData["type_{$scoreType->id}"] = [
                        'old' => $oldScore,
                        'new' => $newScore,
                        'diff' => $diff,
                        'error' => $error,
                    ];
                }

                $previewRows[] = [
                    'enrollment_id' => $enrollment->enrollment_id,
                    'code' => $code,
                    'name' => "{$enrollment->last_name} {$enrollment->first_name}",
                    'latin_name' => "{$enrollment->latin_last_name} {$enrollment->latin_first_name}",
                    'gender' => $enrollment->gender == 'M' ? 'ប្រុស' : 'ស្រី',
                    'scores' => $scoresData,
                    'is_valid' => $isValidRow,
                    'errors' => $rowErrors,
                ];
            }

            // Output columns structure for table headers in preview modal
            $modalHeaders = [];
            foreach ($mappedColumns as $colIdx => $scoreType) {
                $modalHeaders[] = [
                    'id' => $scoreType->id,
                    'name' => $scoreType->name,
                    'max_score' => $scoreType->max_score,
                ];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'rows' => $previewRows,
                    'headers' => $modalHeaders,
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Score Import Preview Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'ការអានឯកសារ Excel បានបរាជ័យ៖ ' . $e->getMessage(),
            ], 500);
        }
    }

    public function importFinal(Request $request)
    {
        $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'semester_id' => 'required|exists:academic_semesters,id',
            'rows' => 'required|array',
        ]);

        try {
            DB::beginTransaction();

            $successCount = 0;

            foreach ($request->rows as $row) {
                if (empty($row['is_valid']))
                    continue;

                $enrollmentId = $row['enrollment_id'];
                $scores = $row['scores'];

                foreach ($scores as $typeKey => $scoreData) {
                    $scoreTypeId = (int) str_replace('type_', '', $typeKey);
                    $newScore = $scoreData['new'];

                    $scoreModel = Score::where([
                        'student_enrollment_id' => $enrollmentId,
                        'subject_id' => $request->subject_id,
                        'score_type_id' => $scoreTypeId,
                        'semester_id' => $request->semester_id,
                    ])->first();

                    if (!$scoreModel) {
                        $scoreModel = new Score();
                        $scoreModel->student_enrollment_id = $enrollmentId;
                        $scoreModel->subject_id = $request->subject_id;
                        $scoreModel->score_type_id = $scoreTypeId;
                        $scoreModel->semester_id = $request->semester_id;
                    }

                    $scoreModel->score = $newScore !== null ? (float) $newScore : null;
                    $scoreModel->teacher_id = Auth::user()->teacher_id ?? null;
                    $scoreModel->created_by_id = Auth::id();
                    $scoreModel->save();
                }

                // Send background notification
                $enrollment = StudentEnrollment::with(['student.userInformation.user'])->find($enrollmentId);
                $studentUser = $enrollment->student->userInformation->user ?? null;
                if ($studentUser && $studentUser->notify_system) {
                    $subject = Subject::find($request->subject_id);
                    $subjectName = $subject->name ?? 'មុខវិជ្ជា';

                    SendNotification::dispatch(
                        NotificationService::toUser($studentUser->id)
                            ->title('ជូនដំណឹងអំពីពិន្ទុ')
                            ->subtitle($subjectName)
                            ->message("ពិន្ទុសិក្សាថ្មីរបស់អ្នកត្រូវបានកែប្រែ ឬបញ្ចូលតាមរយៈការនាំចូល (Import)")
                            ->category('score_update')
                            ->url('/myTranscript')
                    );
                }

                $successCount++;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'imported_count' => $successCount,
                'message' => "នាំចូលពិន្ទុជោគជ័យសម្រាប់សិស្សចំនួន {$successCount} នាក់ ✅"
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Score Import Final Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'ការនាំចូលពិន្ទុបានបរាជ័យ៖ ' . $e->getMessage(),
            ], 500);
        }
    }
}
