<?php

namespace App\Http\Controllers\Educational\Student;
use App\Http\Controllers\Controller;
use App\Models\Educational\Structure\{Subject, Major};
use App\Models\Educational\Calendar\{AcademicYear, Semester};
use App\Models\Educational\Student\{Student, StudentAttendance};
use App\Models\Educational\Timetable\StudyShift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StudentAttendanceController extends Controller
{
    public function myAttendance(Request $request)
    {
        $user = auth()->user();
        if (!$user->student) {
            return redirect()->back()->with('error', 'Only students can access their attendance.');
        }

        $student = $user->student;
        $filters = $request->only(['month', 'subject_id']);

        if (empty($filters['month'])) {
            $filters['month'] = now()->format('Y-m');
        }

        $year = substr($filters['month'], 0, 4);
        $monthNum = substr($filters['month'], 5, 2);

        // Fetch attendance records for the student using the relationship
        $attendances = $student->attendances()->with(['subject'])
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $monthNum)
            ->when($filters['subject_id'] ?? null, fn($q) => $q->where('subject_id', $filters['subject_id']))
            ->orderBy('attendance_date', 'desc')
            ->get();

        // Get subjects for filtering
        $subjectIds = $student->attendances()->pluck('subject_id')->unique();
        $subjects = Subject::whereIn('id', $subjectIds)->select('id', 'name')->get();

        // Summary Statistics
        $stats = [
            'present' => $attendances->where('status', 'present')->count(),
            'absent' => $attendances->where('status', 'absent')->count(),
            'permission' => $attendances->filter(fn($a) => in_array($a->status, ['permission', 'excused']))->count(),
            'late' => $attendances->where('status', 'late')->count(),
        ];


        return Inertia::render('Educational/Student/forstudnet/MyAttendance', [
            'attendances' => $attendances,
            'subjects' => $subjects,
            'filters' => $filters,
            'stats' => $stats,
            'student' => [
                'name' => ($student->userInformation->latin_last_name ?? '') . ' ' . ($student->userInformation->latin_first_name ?? ''),
                'code' => $student->code
            ]
        ]);
    }

    public function index(Request $request)
    {
        $academicYears = AcademicYear::orderBy('name', 'desc')->get(['id', 'name', 'generations']);
        $majors = \App\Models\Educational\Structure\MajorDegreeLevel::with(['major:id,name', 'degreeLevel:id,name'])
            ->get()
            ->map(fn($mdl) => [
                'id' => $mdl->id,
                'name' => ($mdl->major->name ?? '') . ' (' . ($mdl->degreeLevel->name ?? '') . ')',
            ]);
        $shifts = StudyShift::select('id', 'name')->get();

        $filters = $request->all();
        if (empty($filters['month'])) {
            $filters['month'] = now()->format('Y-m');
            $request->merge(['month' => $filters['month']]);
        }

        $monthStr = $filters['month'];
        $year = substr($monthStr, 0, 4);
        $monthNum = substr($monthStr, 5, 2);

        $students = [];
        if ($request->academic_year_id && $request->major_degree_level_id) {
            $students = Student::whereHas('enrollments.curriculum', function ($q) use ($request) {
                $q->where('academic_year_id', $request->academic_year_id)
                    ->where('major_degree_level_id', $request->major_degree_level_id)
                    ->when($request->generation_id, fn($sq) => $sq->where('generation_id', $request->generation_id))
                    ->when($request->shift_id, fn($sq) => $sq->where('shift_id', $request->shift_id))
                    ->when($request->year_level, fn($sq) => $sq->where('year_level', $request->year_level));
            })
                ->when($request->search, function ($q, $search) {
                    $q->where(
                        fn($sub) => $sub->where('code', 'like', "%{$search}%")
                            ->orWhereHas(
                                'userInformation',
                                fn($uq) => $uq->where('latin_first_name', 'like', "%{$search}%")
                                    ->orWhere('latin_last_name', 'like', "%{$search}%")
                                    ->orWhere('first_name', 'like', "%{$search}%")
                                    ->orWhere('last_name', 'like', "%{$search}%")
                            )
                    );
                })
                ->with([
                    'userInformation:id,first_name,last_name,latin_first_name,latin_last_name,gender,dob,avatar',
                    'enrollments.curriculum' => function ($q) use ($request) {
                        $q->where('academic_year_id', $request->academic_year_id)
                            ->where('major_degree_level_id', $request->major_degree_level_id);
                    },
                    'attendances' => function ($q) use ($request, $year, $monthNum) {
                        $q->whereYear('attendance_date', $year)
                            ->whereMonth('attendance_date', $monthNum)
                            ->when($request->subject_id, fn($sq) => $sq->where('subject_id', $request->subject_id));
                    },
                ])
                ->orderBy('code')
                ->get();

            // Fetch teacher attendances for the same period and criteria
            $teacherAttendances = \App\Models\Educational\Teacher\TeacherAttendance::whereYear('attendance_date', $year)
                ->whereMonth('attendance_date', $monthNum)
                ->where([
                    'major_degree_level_id' => $request->major_degree_level_id,
                    'academic_year_id' => $request->academic_year_id,
                    'subject_id' => $request->subject_id
                ])
                ->get();
        }

        $sessionProgress = null;
        if ($request->academic_year_id && $request->major_degree_level_id && $request->subject_id) {
            $curriculum = \App\Models\Educational\Curriculum\Curriculum::where([
                'academic_year_id' => $request->academic_year_id,
                'major_degree_level_id' => $request->major_degree_level_id,
                'semester_id' => $request->semester_id,
                'shift_id' => $request->shift_id,
                'year_level' => $request->year_level,
                'generation_id' => $request->generation_id,
            ])->first();

            if ($curriculum) {
                $curriculumSubject = \App\Models\Educational\Curriculum\CurriculumSubject::where([
                    'curriculum_id' => $curriculum->id,
                    'subject_id' => $request->subject_id,
                ])->first();

                if ($curriculumSubject && $curriculumSubject->sessions > 0) {
                    $recordedSessions = StudentAttendance::where([
                        'subject_id' => $request->subject_id
                    ])
                    ->whereIn('student_id', $students->pluck('id'))
                    ->select('attendance_date', 'session')
                    ->groupBy('attendance_date', 'session')
                    ->get()
                    ->count();

                    $sessionProgress = [
                        'total' => $curriculumSubject->sessions,
                        'recorded' => $recordedSessions,
                        'remaining' => max(0, $curriculumSubject->sessions - $recordedSessions),
                        'is_complete' => $recordedSessions >= $curriculumSubject->sessions
                    ];
                }
            }
        }

        $semesters = $request->academic_year_id

            ? Semester::where('academic_year_id', $request->academic_year_id)->select('id', 'name')->get()
            : [];

        $subjects = $request->major_degree_level_id
            ? \App\Models\Educational\Structure\Subject::where('major_id', \App\Models\Educational\Structure\MajorDegreeLevel::find($request->major_degree_level_id)?->major_id)->select('id', 'name')->get()
            : [];

        return Inertia::render('Educational/Attendance/Index', [
            'students' => $students,
            'teacherAttendances' => $teacherAttendances ?? [],
            'sessionProgress' => $sessionProgress,
            'academicYears' => $academicYears,

            'generations' => $academicYears,
            'semesters' => $semesters,
            'majors' => $majors,
            'subjects' => $subjects,
            'shifts' => $shifts,
            'filters' => $filters,
        ]);
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'month' => 'required|date_format:Y-m',
                'subject_id' => 'required|exists:subjects,id',
                'session' => 'nullable|integer',
                'time_slots_id' => 'nullable|exists:time_slots,id',
                'attendances' => 'required|array',
                'attendances.*.student_id' => 'required|exists:students,id',
                'attendances.*.student_enrollment_id' => 'required|exists:student_enrollments,id',
                'attendances.*.days' => 'nullable|array',
            ]);

            DB::transaction(function () use ($request) {
                foreach ($request->attendances as $att) {
                    foreach ($att['days'] as $date => $status) {
                        if (empty($status) || $status === 'none') {
                            StudentAttendance::where([
                                'student_id' => $att['student_id'],
                                'student_enrollment_id' => $att['student_enrollment_id'],
                                'subject_id' => $request->subject_id,
                                'attendance_date' => $date,
                                'session' => $request->input('session', 1),
                            ])->delete();
                        } else {
                            StudentAttendance::updateOrCreate(
                                [
                                    'student_id' => $att['student_id'],
                                    'student_enrollment_id' => $att['student_enrollment_id'],
                                    'subject_id' => $request->subject_id,
                                    'attendance_date' => $date,
                                    'session' => $request->input('session', 1),
                                ],
                                [
                                    'status' => $status,
                                    'remarks' => $att['remarks'] ?? null,
                                ]
                            );
                        }
                    }
                }
            });

            return back()->with('success', 'Attendance recorded successfully.');
        } catch (\Exception $e) {
            \Log::error('Attendance Store Error: ' . $e->getMessage());
            return back()->withErrors(['message' => 'Saving failed: ' . $e->getMessage()]);
        }
    }

    public function pdf(Request $request)
    {
        $data = $this->prepareAttendanceData($request);
        $html = view('Educational.pdf.attendance', $data)->render();
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_top' => 15,
            'margin_bottom' => 15,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'autoArabic' => true,
            'useSubstitutions' => false,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => ['R' => 'KhmerOSbattambang.ttf', 'useOTL' => 0xFF],
                'Kantumruy_Pro' => ['R' => 'Kantumruy_Pro/static/KantumruyPro-Regular.ttf', 'useOTL' => 0xFF],
                'muol' => ['R' => 'KHMMOOL.TTF', 'useOTL' => 0xFF],
                'siemreap' => ['R' => 'KhmerOSsiemreap.ttf', 'useOTL' => 0xFF],
                'tacteng' => ['R' => 'TACTENG.TTF'],
            ],
        ]);
        $mpdf->WriteHTML($html);
        return $mpdf->Output('attendance_report.pdf', 'I');
    }

    public function excle(Request $request)
    {
        $data = $this->prepareAttendanceData($request);
        $html = view('Educational.pdf.attendance', $data)->render();
        $filename = 'attendance_' . now()->format('Ymd_His') . '.xls';
        return response("\xEF\xBB\xBF" . $html)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', "attachment; filename=\"$filename\"")
            ->header('Cache-Control', 'max-age=0');
    }

    public function csv(Request $request)
    {
        $data = $this->prepareAttendanceData($request);
        $filename = 'attendance_' . now()->format('Ymd_His') . '.csv';
        return response()->stream(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Student Name', 'Code', 'Month', 'Presents', 'Absents', 'Leaves']);
            foreach ($data['students'] as $s) {
                fputcsv($handle, [
                    $s->userInformation->full_name ?? ($s->userInformation->first_name . ' ' . $s->userInformation->last_name),
                    $s->code,
                    $data['filters']['month'],
                    $s->attendances->where('status', 'present')->count(),
                    $s->attendances->where('status', 'absent')->count(),
                    $s->attendances->where('status', 'permission')->count()
                ]);
            }
            fclose($handle);
        }, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => "attachment; filename=\"$filename\""]);
    }

    private function prepareAttendanceData(Request $request)
    {
        $monthStr = $request->input('month', now()->format('Y-m'));
        $year = substr($monthStr, 0, 4);
        $monthNum = substr($monthStr, 5, 2);
        $students = Student::whereHas('enrollments.curriculum', function ($q) use ($request) {
            $q->where('academic_year_id', $request->academic_year_id)->where('major_degree_level_id', $request->major_degree_level_id)
                ->when($request->shift_id, fn($sq) => $sq->where('shift_id', $request->shift_id))
                ->when($request->year_level, fn($sq) => $sq->where('year_level', $request->year_level));
        })->with([
                    'userInformation',
                    'attendances' => function ($q) use ($request, $year, $monthNum) {
                        $q->whereYear('attendance_date', $year)->whereMonth('attendance_date', $monthNum)
                            ->when($request->subject_id, fn($sq) => $sq->where('subject_id', $request->subject_id))
                            ->when($request->time_slots_id, fn($sq) => $sq->where('time_slots_id', $request->time_slots_id));
                    }
                ])->orderBy('code')->get();

        $mdl = \App\Models\Educational\Structure\MajorDegreeLevel::with(['major.department.faculty', 'degreeLevel'])->find($request->major_degree_level_id);
        return [
            'students' => $students,
            'filters' => $request->all(),
            'max_sessions' => 4, // Sync with frontend
            'major' => $mdl?->major,
            'degreeLevel' => $mdl?->degreeLevel,
            'faculty' => $mdl?->major?->department?->faculty,
            'academicYear' => AcademicYear::find($request->academic_year_id),
            'semester' => Semester::find($request->semester_id),
            'subject' => Subject::find($request->subject_id),
            'shift' => StudyShift::find($request->shift_id),
            'yearLevel' => $request->year_level,
            'monthName' => \Carbon\Carbon::createFromFormat('Y-m', $monthStr)->format('F Y'),
            'exportedBy' => auth()->user()?->name ?? auth()->user()?->email,
            'date' => now()->format('d/m/Y'),
        ];
    }

    public function downloadZip(Request $request)
    {
        $selectedAcademicYearId = $request->input('academic_year_id');
        $majorDegreeLevelId = $request->input('major_degree_level_id');
        $month = $request->input('month', now()->format('Y-m'));

        if (!$selectedAcademicYearId || !$majorDegreeLevelId) {
            return back()->with('error', 'សូមជ្រើសរើសឆ្នាំសិក្សា និងជំនាញសិន!');
        }

        $curriculums = \App\Models\Educational\Curriculum\Curriculum::where('academic_year_id', $selectedAcademicYearId)
            ->where('major_degree_level_id', $majorDegreeLevelId)
            ->when($request->generation_id, fn($q, $v) => $q->where('generation_id', $v))
            ->when($request->shift_id, fn($q, $v) => $q->where('shift_id', $v))
            ->when($request->year_level, fn($q, $v) => $q->where('year_level', $v))
            ->with(['generation', 'majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'studyShift', 'subjects'])
            ->get();

        if ($curriculums->isEmpty()) {
            return back()->with('error', 'មិនមានទិន្នន័យវត្តមានសម្រាប់លក្ខខណ្ឌនេះទេ!');
        }

        $zip = new \ZipArchive();
        $zipFileName = 'attendance_' . now()->format('Ymd_His') . '.zip';
        $zipPath = tempnam(sys_get_temp_dir(), 'zip');

        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== TRUE) {
            return back()->with('error', 'Could not create ZIP file.');
        }

        $mpdfConfig = [
            'mode' => 'utf-8', 'format' => 'A4-L', 'margin_top' => 15, 'margin_bottom' => 15,
            'autoScriptToLang' => true, 'autoLangToFont' => true, 'useSubstitutions' => false,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => ['R' => 'KhmerOSbattambang.ttf', 'useOTL' => 0xFF],
                'Kantumruy_Pro' => ['R' => 'Kantumruy_Pro/static/KantumruyPro-Regular.ttf', 'useOTL' => 0xFF],
                'muol' => ['R' => 'KHMMOOL.TTF', 'useOTL' => 0xFF],
                'siemreap' => ['R' => 'KhmerOSsiemreap.ttf', 'useOTL' => 0xFF],
                'tacteng' => ['R' => 'TACTENG.TTF'],
            ],
        ];

        foreach ($curriculums as $cur) {
            foreach ($cur->subjects as $subject) {
                $subRequest = new Request($request->all());
                $subRequest->merge([
                    'subject_id' => $subject->id,
                    'academic_year_id' => $cur->academic_year_id,
                    'semester_id' => $cur->semester_id,
                    'major_degree_level_id' => $cur->major_degree_level_id,
                    'generation_id' => $cur->generation_id,
                    'shift_id' => $cur->shift_id,
                    'year_level' => $cur->year_level,
                    'month' => $month
                ]);

                try {
                    $data = $this->prepareAttendanceData($subRequest);
                    $html = view('Educational.pdf.attendance', $data)->render();

                    $mpdf = new \Mpdf\Mpdf($mpdfConfig);
                    $mpdf->WriteHTML($html);
                    $pdfContent = $mpdf->Output('', 'S');

                    $genYearDir = ($cur->generation->name ?? 'Gen ' . $cur->generation_id) . " - Year " . $cur->year_level;
                    $majorDir = ($cur->majorDegreeLevel->major->name ?? 'Unknown') . " (" . ($cur->majorDegreeLevel->degreeLevel->name ?? '') . ")";
                    $shiftDir = ($cur->studyShift->name ?? 'Shift');
                    $subFile = ($subject->name ?? 'Subject') . ".pdf";

                    $zip->addFromString("$genYearDir/$majorDir/$shiftDir/$subFile", $pdfContent);
                    unset($mpdf, $html, $pdfContent);
                } catch (\Exception $e) { continue; }
            }
        }

        $zip->close();
        while (ob_get_level()) ob_end_clean();

        if (!file_exists($zipPath) || filesize($zipPath) === 0) {
            return back()->with('error', 'Failed to generate ZIP.');
        }

        return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
    }
}
