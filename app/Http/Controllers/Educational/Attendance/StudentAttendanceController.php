<?php

namespace App\Http\Controllers\Educational\Attendance;
use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\{AcademicYear, Semester};
use App\Models\Educational\Student\{Student, StudentAttendance};
use App\Models\Educational\Timetable\StudyShift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Auth, Log};
use Inertia\Inertia;
use App\Jobs\{SendNotification, SendTelegramNotification};
use App\Services\Notification\{NotificationService, TelegramFluent};
use App\Services\PdfService;
use App\Models\Educational\Structure\{Major, Subject, MajorDegreeLevel};
use App\Models\Educational\Curriculum\{Curriculum, CurriculumSubject};
use App\Models\Educational\Teacher\TeacherAttendance;
use App\Models\Educational\Timetable\TimeSlot;
use Carbon\Carbon;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class StudentAttendanceController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:academic.attendances.view', only: ['index', 'show', 'showStudent', 'pdf', 'excel', 'csv', 'downloadZip']),
            new Middleware('permission:academic.attendances.create', only: ['store']),
        ];
    }
    public function index(Request $request)
    {
        $academicYears = AcademicYear::getCachedList();
        $user = Auth::user();

        if ($user && $user->hasRole(['admin', 'Admin', 'Super-Admin'])) {
            $majorsData = MajorDegreeLevel::getCachedList();
        } else {
            $teacherId = $user->teacher->id ?? null;
            $majorsData = $teacherId
                ? MajorDegreeLevel::getMyMajorDegreeLevel($teacherId)
                : collect();
        }

        $majors = $majorsData->map(fn($mdl) => [
            'id' => $mdl->id,
            'name' => ($mdl->major->name ?? '') . ' (' . ($mdl->degreeLevel->name ?? '') . ')',
        ])->values();
        $shifts = StudyShift::getCachedList();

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
            $teacherAttendances = TeacherAttendance::whereYear('attendance_date', $year)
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
            $curriculum = Curriculum::where([
                'academic_year_id' => $request->academic_year_id,
                'major_degree_level_id' => $request->major_degree_level_id,
                'semester_id' => $request->semester_id,
                'shift_id' => $request->shift_id,
                'year_level' => $request->year_level,
                'generation_id' => $request->generation_id,
            ])->first();

            if ($curriculum) {
                $curriculumSubject = CurriculumSubject::where([
                    'curriculum_id' => $curriculum->id,
                    'subject_id' => $request->subject_id,
                ])->first();

                if ($curriculumSubject && $curriculumSubject->sessions > 0) {
                    $recordedSessionsQuery = TeacherAttendance::where([
                        'subject_id' => $request->subject_id,
                        'major_degree_level_id' => $request->major_degree_level_id,
                        'academic_year_id' => $request->academic_year_id,
                        'semester_id' => $request->semester_id,
                        'shift_id' => $request->shift_id,
                        'generation_id' => $request->generation_id,
                        'year_level' => $request->year_level,
                    ]);

                    $recordedCount = $recordedSessionsQuery->count();
                    $recordedSessionNumbers = $recordedSessionsQuery->pluck('session')->toArray();
                    $allSessionNumbers = range(1, $curriculumSubject->sessions);
                    $missingSessionNumbers = array_values(array_diff($allSessionNumbers, $recordedSessionNumbers));

                    $sessionProgress = [
                        'total' => $curriculumSubject->sessions,
                        'recorded' => $recordedCount,
                        'remaining' => max(0, $curriculumSubject->sessions - $recordedCount),
                        'missing_sessions' => $missingSessionNumbers,
                        'is_complete' => $recordedCount >= $curriculumSubject->sessions
                    ];
                }
            }
        }

        // ── Filter subjects based on curriculum context ──────────────────
        $curriculumQuery = Curriculum::query();
        $curriculumParams = ['academic_year_id', 'major_degree_level_id', 'semester_id', 'shift_id', 'generation_id', 'year_level'];
        $hasCurriculumFilter = false;
        foreach ($curriculumParams as $param) {
            if ($request->filled($param)) {
                $curriculumQuery->where($param, $request->input($param));
                $hasCurriculumFilter = true;
            }
        }

        $subjectIds = null;
        if ($hasCurriculumFilter) {
            $curriculumIds = $curriculumQuery->pluck('id');
            $subjectIds = CurriculumSubject::whereIn('curriculum_id', $curriculumIds)
                ->pluck('subject_id')
                ->unique();
        }

        $subjects = Subject::query()
            ->when($subjectIds, fn($q) => $q->whereIn('id', $subjectIds))
            ->get();

        $semesters = $request->academic_year_id
            ? Semester::getCachedList($request->academic_year_id)
            : [];

            $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'student_attendance')
            ->with('causer')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn($a) => [
                'id' => $a->id,
                'description' => $a->description,
                'event' => $a->event,
                'causer_name' => $a->causer?->name ?? $a->causer?->email ?? 'System',
                'properties' => $a->properties,
                'created_at' => $a->created_at?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Educational/Attendance/Index', [
            'students' => $students,
            'teacherAttendances' => $teacherAttendances ?? [],
            'sessionProgress' => $sessionProgress,
            'activities' => $activities,
            'dropdowns' => [
                'academicYears' => $academicYears,
                'generations' => $academicYears,
                'semesters' => $semesters,
                'majors' => $majors,
                'subjects' => $subjects,
                'shifts' => $shifts,
            ],
            'filters' => $filters,
        ]);
    }

    public function show(Request $request)
    {
        $data = $this->prepareAttendanceData($request);
        return Inertia::render('Educational/Attendance/Show', $data);
    }

    public function showStudent(Request $request)
    {
        $studentId = $request->student_id;
        if (!$studentId) {
            return back()->with('error', 'Student ID is required.');
        }

        $monthStr = $request->input('month', now()->format('Y-m'));
        $year = substr($monthStr, 0, 4);
        $monthNum = substr($monthStr, 5, 2);

        $student = Student::with([
            'userInformation',
            'attendances' => function ($q) use ($request, $year, $monthNum) {
                $q->whereYear('attendance_date', $year)
                    ->whereMonth('attendance_date', $monthNum)
                    ->when($request->subject_id, fn($sq) => $sq->where('subject_id', $request->subject_id))
                    ->with(['subject']);
            }
        ])->findOrFail($studentId);

        // Fetch all teacher attendances for the same period and subject to match manually
        $teacherLogs = \App\Models\Educational\Teacher\TeacherAttendance::with(['teacher.userInformation'])
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $monthNum)
            ->when($request->subject_id, fn($q) => $q->where('subject_id', $request->subject_id))
            ->get();

        $student->attendances->each(function ($att) use ($teacherLogs) {
            // Find the EXACT match for this specific date and session
            $match = $teacherLogs->first(function ($log) use ($att) {
                // Use string comparison for dates to avoid any Carbon/Timezone mismatch
                $logDate = $log->attendance_date instanceof Carbon ? $log->attendance_date->format('Y-m-d') : date('Y-m-d', strtotime($log->attendance_date));
                $attDate = $att->attendance_date instanceof Carbon ? $att->attendance_date->format('Y-m-d') : date('Y-m-d', strtotime($att->attendance_date));

                return $logDate === $attDate
                    && (int) $log->session === (int) $att->session
                    && (int) $log->subject_id === (int) $att->subject_id;
            });

            if ($match) {
                $att->teacher_detail = [
                    'name' => $match->teacher->userInformation->full_name_kh ?? $match->teacher->userInformation->full_name ?? 'N/A',
                    'content' => $match->lesson_content,
                    'start_time' => $match->start_time ?? null,
                    'end_time' => $match->end_time ?? null,
                ];
            } else {
                $att->teacher_detail = null;
            }
        });

        // Calculate Missing Sessions: Teacher has a log but student has no attendance record
        $missingSessions = $teacherLogs->filter(function ($log) use ($student) {
            return !$student->attendances->contains(function ($att) use ($log) {
                $logDate = $log->attendance_date instanceof Carbon ? $log->attendance_date->format('Y-m-d') : date('Y-m-d', strtotime($log->attendance_date));
                $attDate = $att->attendance_date instanceof Carbon ? $att->attendance_date->format('Y-m-d') : date('Y-m-d', strtotime($att->attendance_date));

                return $logDate === $attDate
                    && (int) $log->session === (int) $att->session
                    && (int) $log->subject_id === (int) $att->subject_id;
            });
        })->map(function ($log) {
            return [
                'id' => $log->id,
                'date' => $log->attendance_date,
                'session' => $log->session,
                'subject' => $log->subject?->name,
                'teacher' => $log->teacher->userInformation->full_name_kh ?? $log->teacher->userInformation->full_name ?? 'N/A',
                'content' => $log->lesson_content,
            ];
        })->values();

        $subjects = Subject::whereIn('id', $student->attendances->pluck('subject_id'))->get();

        return Inertia::render('Educational/Attendance/StudentShow', [
            'student' => $student,
            'subjects' => $subjects,
            'missingSessions' => $missingSessions,
            'filters' => $request->all(),
            'monthName' => Carbon::createFromFormat('Y-m', $monthStr)->format('F Y'),
            'date' => now()->format('d/m/Y'),
        ]);
    }


    public function store(Request $request)
    {
        try {
            $request->validate([
                'month' => 'required|date_format:Y-m',
                'subject_id' => 'required|exists:subjects,id',
                'session' => 'nullable|integer',
                'time_slots_id' => 'nullable|exists:timetables_time_slots,id',
                'attendances' => 'required|array',
                'attendances.*.student_id' => 'required|exists:students,id',
                'attendances.*.student_enrollment_id' => 'required|exists:student_enrollments,id',
                'attendances.*.days' => 'nullable|array',
            ]);

            DB::transaction(function () use ($request) {
                $subject = Subject::find($request->subject_id);
                $subjectName = $subject->name ?? 'មុខវិជ្ជា';
                $session = $request->input('session', 1);

                $timeSlotName = '-';
                if ($request->filled('time_slots_id')) {
                    $timeSlot = TimeSlot::find($request->time_slots_id);
                    if ($timeSlot) {
                        $timeSlotName = $timeSlot->session_time_start . ' - ' . $timeSlot->session_time_end;
                    }
                }

                $markerName = auth()->user()->name ?? 'System';

                foreach ($request->attendances as $att) {
                    // Load student with user information for notifications
                    $student = Student::with(['userInformation.user', 'userInformation.telegramChat'])->find($att['student_id']);
                    $studentUser = $student?->userInformation?->user;
                    $telegramChat = $student?->userInformation?->telegramChat;

                    foreach ($att['days'] as $date => $status) {
                        if (empty($status) || $status === 'none') {
                            StudentAttendance::where([
                                'student_id' => $att['student_id'],
                                'student_enrollment_id' => $att['student_enrollment_id'],
                                'subject_id' => $request->subject_id,
                                'attendance_date' => $date,
                                'session' => $session,
                            ])->delete();
                        } else {
                            $attendance = StudentAttendance::updateOrCreate(
                                [
                                    'student_id' => $att['student_id'],
                                    'student_enrollment_id' => $att['student_enrollment_id'],
                                    'subject_id' => $request->subject_id,
                                    'attendance_date' => $date,
                                    'session' => $session,
                                ],
                                [
                                    'status' => $status,
                                    'remarks' => $att['remarks'] ?? null,
                                ]
                            );

                            // Send Notification if student user exists
                            if ($studentUser && $attendance->wasRecentlyCreated || ($attendance->wasChanged('status') && $status !== 'present')) {
                                $statusText = match ($status) {
                                    'present' => 'វត្តមាន',
                                    'absent' => 'អវត្តមាន',
                                    'late' => 'មកយឺត',
                                    'permission' => 'ច្បាប់',
                                    default => $status
                                };

                                $dateFormatted = Carbon::parse($date)->format('d-m-Y');

                                // In-App Notification
                                if ($studentUser->notify_system) {
                                    SendNotification::dispatch(
                                        NotificationService::toUser($studentUser->id)
                                            ->title("ជូនដំណឹងអំពីវត្តមាន")
                                            ->subtitle($subjectName)
                                            ->message("មុខវិជ្ជា៖ $subjectName\nវេនទី៖ $session\nម៉ោង៖ $timeSlotName\nស្ថានភាព៖ $statusText\nអ្នកចុះវត្តមាន៖ $markerName")
                                            ->category("attendance_update")
                                            ->url("/myAttendance")
                                    );
                                }

                                // Telegram Notification
                                if ($studentUser->notify_telegram && $telegramChat && $telegramChat->chat_id) {
                                    SendTelegramNotification::dispatch(
                                        TelegramFluent::make()
                                            ->chat($telegramChat->chat_id)
                                            ->title("📝 វត្តមាន៖ $subjectName")
                                            ->message(
                                                "<b>កាលបរិច្ឆេទ៖</b> $dateFormatted\n" .
                                                "<b>មុខវិជ្ជា៖</b> $subjectName\n" .
                                                "<b>វេនទី៖</b> $session\n" .
                                                "<b>ម៉ោង៖</b> $timeSlotName\n" .
                                                "<b>អ្នកចុះវត្តមាន៖</b> $markerName\n" .
                                                "<b>ស្ថានភាព៖</b> <b>$statusText</b>\n" .
                                                "<a href=\"" . url('/myAttendance') . "\">មើលលម្អិត</a>"
                                            )
                                    );
                                }
                            }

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
        $html = view('Educational.pdf.attendance.student_attendance', $data)->render();
        $mpdf = PdfService::createMpdf([
            'format' => 'A4-L',
        ]);
        $mpdf->WriteHTML($html);
        return $mpdf->Output('attendance_report.pdf', 'I');
    }

    public function excel(Request $request)
    {
        $data = $this->prepareAttendanceData($request);
        $html = view('Educational.pdf.attendance.student_attendance', $data)->render();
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
            $q->where('academic_year_id', $request->academic_year_id)
                ->where('major_degree_level_id', $request->major_degree_level_id)
                ->when($request->semester_id, fn($sq) => $sq->where('semester_id', $request->semester_id))
                ->when($request->shift_id, fn($sq) => $sq->where('shift_id', $request->shift_id))
                ->when($request->generation_id, fn($sq) => $sq->where('generation_id', $request->generation_id))
                ->when($request->year_level, fn($sq) => $sq->where('year_level', $request->year_level));
        })->with([
                    'userInformation',
                    'attendances' => function ($q) use ($request, $year, $monthNum) {
                        $q->whereYear('attendance_date', $year)->whereMonth('attendance_date', $monthNum)
                            ->when($request->subject_id, fn($sq) => $sq->where('subject_id', $request->subject_id))
                            ->when($request->time_slots_id, fn($sq) => $sq->where('time_slots_id', $request->time_slots_id));
                    }
                ])->orderBy('code')->get();

        // ── Calculate max sessions from curriculum ──────────────────
        $maxSessions = 4; // Default fallback
        $curriculum = Curriculum::where([
            'academic_year_id' => $request->academic_year_id,
            'major_degree_level_id' => $request->major_degree_level_id,
            'semester_id' => $request->semester_id,
            'shift_id' => $request->shift_id,
            'year_level' => $request->year_level,
            'generation_id' => $request->generation_id,
        ])->first();

        if ($curriculum) {
            $curriculumSubject = CurriculumSubject::where([
                'curriculum_id' => $curriculum->id,
                'subject_id' => $request->subject_id,
            ])->first();
            if ($curriculumSubject && $curriculumSubject->sessions > 0) {
                $maxSessions = $curriculumSubject->sessions;
            }
        }

        $teacherAttendances = TeacherAttendance::with('teacher.userInformation')
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $monthNum)
            ->where([
                'major_degree_level_id' => $request->major_degree_level_id,
                'academic_year_id' => $request->academic_year_id,
                'subject_id' => $request->subject_id
            ])
            ->when($request->semester_id, fn($q) => $q->where('semester_id', $request->semester_id))
            ->when($request->generation_id, fn($q) => $q->where('generation_id', $request->generation_id))
            ->when($request->shift_id, fn($q) => $q->where('shift_id', $request->shift_id))
            ->when($request->year_level, fn($q) => $q->where('year_level', $request->year_level))
            ->orderBy('attendance_date')
            ->orderBy('session')
            ->get();

        // Unique teaching events for columns
        $taughtSessions = $teacherAttendances->map(fn($ta) => [
            'date' => $ta->attendance_date->format('Y-m-d'),
            'formatted_date' => $ta->attendance_date->format('d/m'),
            'session' => $ta->session,
            'lesson_content' => $ta->lesson_content,
            'teacher_name' => $ta->teacher?->userInformation?->full_name_kh ?? $ta->teacher?->userInformation?->name ?? 'N/A'
        ])->unique(fn($item) => $item['date'] . '-' . $item['session'])->values();

        $mdl = MajorDegreeLevel::with(['major.department.faculty', 'degreeLevel'])->find($request->major_degree_level_id);
        return [
            'students' => $students,
            'teacherAttendances' => $teacherAttendances,
            'taughtSessions' => $taughtSessions,
            'filters' => $request->all(),
            'max_sessions' => $maxSessions,
            'major' => $mdl?->major,
            'degreeLevel' => $mdl?->degreeLevel,
            'faculty' => $mdl?->major?->department?->faculty,
            'academicYear' => AcademicYear::find($request->academic_year_id),
            'semester' => Semester::find($request->semester_id),
            'subject' => Subject::find($request->subject_id),
            'shift' => StudyShift::find($request->shift_id),
            'yearLevel' => $request->year_level,
            'monthName' => Carbon::createFromFormat('Y-m', $monthStr)->format('F Y'),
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

        $curriculums = Curriculum::where('academic_year_id', $selectedAcademicYearId)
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

        $mpdfConfig = PdfService::getMpdfConfig([
            'format' => 'A4-L',
        ]);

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
                    $html = view('Educational.pdf.attendance.student_attendance', $data)->render();

                    $mpdf = new \Mpdf\Mpdf($mpdfConfig);
                    $mpdf->WriteHTML($html);
                    $pdfContent = $mpdf->Output('', 'S');

                    $genYearDir = ($cur->generation->name ?? 'Gen ' . $cur->generation_id) . " - Year " . $cur->year_level;
                    $majorDir = ($cur->majorDegreeLevel->major->name ?? 'Unknown') . " (" . ($cur->majorDegreeLevel->degreeLevel->name ?? '') . ")";
                    $shiftDir = ($cur->studyShift->name ?? 'Shift');
                    $subFile = ($subject->name ?? 'Subject') . ".pdf";

                    $zip->addFromString("$genYearDir/$majorDir/$shiftDir/$subFile", $pdfContent);
                    unset($mpdf, $html, $pdfContent);
                } catch (\Exception $e) {
                    continue;
                }
            }
        }

        $zip->close();
        while (ob_get_level())
            ob_end_clean();

        if (!file_exists($zipPath) || filesize($zipPath) === 0) {
            return back()->with('error', 'Failed to generate ZIP.');
        }

        return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
    }
}
