<?php
namespace App\Http\Controllers\Educational\timetable;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Calendar\{AcademicYear, Semester};
use App\Models\Educational\Teacher\{Teacher, TeacherTeachingTime};
use App\Models\Educational\Timetable\{StudyShift, Timetable, TimeSlot};
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Educational\RoomManagement\Room;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class TimetableController extends Controller
{
    public function indexjson()
    {
        return Timetable::with([
            'major',
            'academicYear',
            'timeSlot',
            'teacher',
            'room',
            'semester'
        ])->get();
    }

    // 🔹 Private helper to check if sufficient filters are provided
    private function hasSufficientFilters(Request $request): bool
    {
        // លក្ខខណ្ឌទី ១: មើលតាមថ្នាក់ (ត្រូវមានគ្រប់ Group ដូចជា ជំនាញ ឆ្នាំ ឆមាស វេន...)
        $isClassView = $request->filled([
            'major_degree_level_id',
            'academic_years_id',
            'generation_id',
            'semester_id',
            'shift_id',
            'year_level',
        ]);

        // លក្ខខណ្ឌទី ២: មើលតាមគ្រូ ឬ បន្ទប់ (គ្រាន់តែមាន ឆ្នាំសិក្សា + ឆមាស + គ្រូ/បន្ទប់)
        $isResourceView = ($request->filled('academic_years_id') || $request->filled('academic_year_id'))
            && $request->filled('semester_id')
            && ($request->filled('teacher_id') || $request->filled('room_id'));

        return $isClassView || $isResourceView;
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $teachers = [];
        $cheack = [];





        # ឆែក គ្រូមិនមាន មុខវិជ្ជានេះ

        $teacherCanTeach = \DB::table('subject_teacher')
            ->where('teacher_id', $request->teacher_id)
            ->where('subject_id', $request->subject_id)
            ->exists();

        if (!$teacherCanTeach) {
            $cheack = [
                'subject_id' => 'គ្រូនេះមិនត្រូវបានកំណត់ឲ្យបង្រៀនមុខវិជ្ជានេះទេ'
            ];

        }



        # ឆែក បន្ទប់មាន គេរៀន
        $roomBusy = Timetable::where('time_slots_id', $request->time_slots_id)
            ->where('academic_year_id', $request->academic_year_id)
            ->where('semester_id', $request->semester_id)
            ->where('shift_id', $request->shift_id)
            ->where('room_id', $request->room_id)
            ->where(function ($q) use ($request) {
                $q->where('teacher_id', '!=', $request->teacher_id)
                    ->orWhere('subject_id', '!=', $request->subject_id)
                    ->orWhere('year_level', '!=', $request->year_level);
            })
            ->exists();

        if ($roomBusy) {
            $cheack = ['room_id' => 'បន្ទប់នេះមានគេរៀនហើយ!'];
        }

        # ឆែក គ្រូមិនមាន ម៉ោងបង្រៀន
        $teacherBusy = Timetable::where('time_slots_id', $request->time_slots_id)
            ->where('teacher_id', $request->teacher_id)
            ->where('academic_year_id', $request->academic_year_id)
            ->where('semester_id', $request->semester_id)
            ->where('shift_id', $request->shift_id)
            ->where(function ($q) use ($request) {
                $q->where('room_id', '!=', $request->room_id)
                    ->orWhere('subject_id', '!=', $request->subject_id)
                    ->orWhere('year_level', '!=', $request->year_level);
            })
            ->exists();

        if ($teacherBusy) {
            $cheack = ['teacher_id' => 'លោកគ្រូ/អ្នកគ្រូនេះ ជាប់ម៉ោងបង្រៀនហើយ!'];
        }




        # ឆែក ក្រុមសិស្សមិនមាន ម៉ោងបង្រៀន
        $classBusy = Timetable::where('time_slots_id', $request->time_slots_id)
            ->where('academic_year_id', $request->academic_year_id)
            ->where('semester_id', $request->semester_id)
            ->where('year_level', $request->year_level)
            ->where('generation_id', $request->generation_id)
            ->where('shift_id', $request->shift_id)
            ->where('major_degree_level_id', $request->major_degree_level_id) // ថែម major បើចង់ឱ្យកាន់តែច្បាស់
            // ->where('major_id',         $data['major_id']) // ថែម major បើចង់ឱ្យកាន់តែច្បាស់
            ->exists();

        if ($classBusy) {
            $cheack = [
                'major_degree_level_id' => 'សិស្សក្រុមនេះ (ឆ្នាំទី/ជំនាន់/ឆមាស) មានម៉ោងរៀនរួចហើយ!'
            ];
        }

        // and add chaeck with CurriculumSubject








        // 1. Base Query For Teachers Options
        $subjectId = $request->input('subject_id', 'all');
        $teachers = \Illuminate\Support\Facades\Cache::remember(
            "timetable_teachers_{$subjectId}",
            \Carbon\Carbon::now()->addDay(),
            function () use ($request) {
                $teachersQuery = Teacher::with('userInformation:id,first_name,last_name');
                if ($request->filled('subject_id')) {
                    $teacherIds = DB::table('subject_teacher')
                        ->where('subject_id', $request->subject_id)
                        ->pluck('teacher_id');
                    $teachersQuery->whereIn('id', $teacherIds);
                }
                return $teachersQuery->get()->map(fn($t) => [
                    'id' => $t->id,
                    'name' => $t->userInformation->first_name . ' ' . $t->userInformation->last_name,
                ]);
            }
        );

        $teacherId = $request->input('teacher_id', 'all');
        $subjects = \Illuminate\Support\Facades\Cache::remember(
            "timetable_subjects_{$teacherId}",
            \Carbon\Carbon::now()->addDay(),
            function () use ($request) {
                $subjectsQuery = Subject::select('id', 'name');
                if ($request->filled('teacher_id')) {
                    $subjectIds = DB::table('subject_teacher')
                        ->where('teacher_id', $request->teacher_id)
                        ->pluck('subject_id');
                    $subjectsQuery->whereIn('id', $subjectIds);
                }
                return $subjectsQuery->get();
            }
        );






        $curriculumSubjects = [];
        if ($request->filled(['major_degree_level_id', 'academic_years_id', 'semester_id', 'shift_id', 'year_level', 'generation_id'])) {
            $curriculum = \App\Models\Educational\Curriculum\Curriculum::where([
                'major_degree_level_id' => $request->major_degree_level_id,
                'academic_year_id' => $request->academic_years_id,
                'semester_id' => $request->semester_id,
                'shift_id' => $request->shift_id,
                'year_level' => $request->year_level,
                'generation_id' => $request->generation_id,
            ])->first();

            if ($curriculum) {
                $curriculumSubjects = \App\Models\Educational\Curriculum\CurriculumSubject::where('curriculum_id', $curriculum->id)
                    ->get()
                    ->map(fn($cs) => [
                        'subject_id' => $cs->subject_id,
                        'teacher_id' => $cs->teacher_id,
                    ]);
            }
        }

        $options = [
            'major_degree_levels' => \Illuminate\Support\Facades\Cache::rememberForever(
                'major_degree_levels_list',
                fn() => MajorDegreeLevel::with(['major:id,name', 'degreeLevel:id,name'])->get(['id', 'major_id', 'degree_level_id'])
            ),
            'teachers' => $teachers,
            'subjects' => $subjects,
            'curriculum_subjects' => $curriculumSubjects,

            'rooms' => \Illuminate\Support\Facades\Cache::rememberForever('rooms_list', fn() => Room::select('id', 'name')->get()),
            'academic_years' => \Illuminate\Support\Facades\Cache::rememberForever('academic_years_list', fn() => AcademicYear::latest('id')->get(['id', 'name', 'generations'])),
            'shifts' => \Illuminate\Support\Facades\Cache::rememberForever('shifts_list', fn() => StudyShift::select('id', 'name')->get()),
        ];

        $selectedAcademicYearId = $request->input('academic_years_id') ?? $request->input('academic_year_id');

        if (!$selectedAcademicYearId) {
            $selectedAcademicYearId = AcademicYear::latest('id')->value('id');
        }

        $options['semesters'] = Semester::where('academic_year_id', $selectedAcademicYearId)->select('id', 'name')->get();

        $grouped = [];
        $timeSlots = TimeSlot::orderBy('session_time_start')



            ->when($request->shift_id, fn($q, $v) => $q->where('shift_id', $v))
            ->get()
            ->map(fn($ts) => [
                'id' => $ts->id,
                'session_day' => trim($ts->session_day),
                'session_time_start' => substr($ts->session_time_start, 0, 5),
                'session_time_end' => substr($ts->session_time_end, 0, 5),
                'label' => trim($ts->label),
            ]);

        if ($this->hasSufficientFilters($request)) {
            $baseQuery = Timetable::filter($request->all())
                ->with(['majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'teacher.userInformation', 'room:id,name', 'subject:id,name', 'timeSlot', 'generation']);

            if ($request->filled('major_degree_level_id') && $request->boolean('show_shared')) {
                $mySlots = Timetable::filter($request->all())
                    ->select(
                        'time_slots_id',
                        'teacher_id',
                        'room_id',
                        'subject_id',
                        'year_level'
                    )
                    ->get();

                if ($mySlots->isNotEmpty()) {
                    $timetables = Timetable::with(['majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'teacher.userInformation', 'room:id,name', 'subject:id,name', 'timeSlot', 'generation'])
                        ->where(function ($q) use ($mySlots) {
                            foreach ($mySlots as $slot) {
                                $q->orWhere(function ($sq) use ($slot) {
                                    $sq->where('time_slots_id', $slot->time_slots_id)
                                        ->where('teacher_id', $slot->teacher_id)
                                        ->where('room_id', $slot->room_id)
                                        ->where('subject_id', $slot->subject_id)
                                        ->where('year_level', $slot->year_level);
                                });
                            }
                        })
                        ->filter($request->only(['academic_years_id', 'academic_year_id', 'semester_id', 'shift_id']))
                        ->get();
                } else {
                    $timetables = collect();
                }
            } else {
                $timetables = $baseQuery->get();
            }

            foreach ($timeSlots as $ts) {
                $timeKey = $ts['session_time_start'] . ' - ' . $ts['session_time_end'];
                if (!isset($grouped[$timeKey])) {
                    $grouped[$timeKey] = ['time' => $timeKey, 'days' => []];
                }

                $matches = $timetables->filter(fn($t) => $t->time_slots_id == $ts['id'])->values();

                $grouped[$timeKey]['days'][$ts['session_day']] = $matches->isNotEmpty() ? $matches->map(fn($m) => [
                    'id' => $m->id,
                    'subject' => $m->subject->name ?? '-',
                    'teacher' => $m->teacher->userInformation->last_name ?? '-',
                    'room' => $m->room->name ?? '-',
                    'time_slots_id' => $m->time_slots_id,
                    'teacher_id' => $m->teacher_id,
                    'room_id' => $m->room_id,
                    'semester_id' => $m->semester_id,
                    'subject_id' => $m->subject_id,
                    'academic_year_id' => $m->academic_year_id,
                    'generation_id' => $m->generation_id,
                    'shift_id' => $m->shift_id,
                    'year_level' => $m->year_level,
                    'major_degree_level_id' => $m->major_degree_level_id,
                    'major_name' => $m->majorDegreeLevel->major->name ?? '-',
                    'degree_level_name' => $m->majorDegreeLevel->degreeLevel->name ?? '-',
                    'generation_name' => $m->generation->generations ?? '-',
                ])->toArray() : null;
            }
        }

        return Inertia::render('Educational/timetables/Index', [
            'grouped' => $grouped,
            'timeSlots' => $timeSlots,
            'options' => $options,
            'cheack' => $cheack,
            'filters' => array_merge($request->all(), [
                'academic_year_name' => $selectedAcademicYearId ? AcademicYear::find($selectedAcademicYearId)?->name : '-',
                'semester_name' => $request->input('semester_id') ? Semester::find($request->semester_id)?->name : '-',
                'shift_name' => $request->input('shift_id') ? StudyShift::find($request->shift_id)?->name : '-',
                'generation_name' => $request->input('generation_id') ? AcademicYear::find($request->generation_id)?->name : '-',
                'academic_years_id' => $selectedAcademicYearId, // Ensure consistent key
            ]),
        ]);
    }


    public function pdf(Request $request)
    {
        $data = $this->prepareExportData($request);

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',  // Landscape A4
            // 'default_font' => 'siemreap',  // Good for default text

            'margin_top' => 5,      // space for header
            'margin_bottom' => 5,   // space for footer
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

        $html = view('educational.timetable.timetable_pdf', $data)->render();
        $mpdf->WriteHTML($html);
        return $mpdf->Output('timetable-' . now()->format('Ymd_His') . '.pdf', 'I');
    }

    public function excle(Request $request)
    {
        $data = $this->prepareExportData($request);
        $html = view('educational.timetable.timetable_pdf', $data)->render();

        $filename = 'timetable_' . now()->format('Ymd_His') . '.xls';
        return response("\xEF\xBB\xBF" . $html)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', "attachment; filename=\"$filename\"")
            ->header('Cache-Control', 'max-age=0');
    }

    public function csv(Request $request)
    {
        $timetables = Timetable::filter($request->all())
            ->with(['teacher.userInformation', 'room', 'subject', 'timeSlot'])
            ->get();

        $filename = 'timetable_' . now()->format('Ymd_His') . '.csv';

        return response()->stream(function () use ($timetables) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Day', 'Time', 'Subject', 'Teacher', 'Room']);

            foreach ($timetables as $t) {
                fputcsv($handle, [
                    $t->timeSlot->session_day ?? '-',
                    ($t->timeSlot->session_time_start ?? '-') . ' - ' . ($t->timeSlot->session_time_end ?? '-'),
                    $t->subject->name ?? '-',
                    $t->teacher->userInformation->last_name ?? '-',
                    $t->room->name ?? '-'
                ]);
            }
            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ]);
    }

    private function prepareExportData(Request $request)
    {
        $grouped = [];
        $timeSlots = TimeSlot::orderBy('session_time_start')
            ->when($request->shift_id && !$request->boolean('show_all_time_slots'), fn($q, $v) => $q->where('shift_id', $v))
            ->get()
            ->map(fn($ts) => [
                'id' => $ts->id,
                'session_day' => trim($ts->session_day),
                'session_time_start' => substr($ts->session_time_start, 0, 5),
                'session_time_end' => substr($ts->session_time_end, 0, 5),
            ]);

        if ($request->filled('major_degree_level_id') && $request->boolean('show_shared')) {
            $mySlots = Timetable::filter($request->all())
                ->select('time_slots_id', 'teacher_id', 'room_id', 'subject_id', 'year_level')
                ->get();

            if ($mySlots->isNotEmpty()) {
                $timetables = Timetable::with(['majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'teacher.userInformation', 'room', 'subject', 'timeSlot', 'generation'])
                    ->where(function ($q) use ($mySlots) {
                        foreach ($mySlots as $slot) {
                            $q->orWhere(function ($sq) use ($slot) {
                                $sq->where('time_slots_id', $slot->time_slots_id)
                                    ->where('teacher_id', $slot->teacher_id)
                                    ->where('room_id', $slot->room_id)
                                    ->where('subject_id', $slot->subject_id)
                                    ->where('year_level', $slot->year_level);
                            });
                        }
                    })
                    ->filter($request->only(['academic_years_id', 'academic_year_id', 'semester_id', 'shift_id']))
                    ->get();
            } else {
                $timetables = collect();
            }
        } else {
            $timetables = Timetable::filter($request->all())
                ->with(['majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'teacher.userInformation', 'room', 'subject', 'timeSlot', 'generation'])
                ->get();
        }



        foreach ($timeSlots as $ts) {
            $timeKey = $ts['session_time_start'] . ' - ' . $ts['session_time_end'];
            if (!isset($grouped[$timeKey])) {
                $grouped[$timeKey] = ['time' => $timeKey, 'days' => []];
            }

            $matches = $timetables->filter(fn($t) => $t->time_slots_id == $ts['id'])->values();

            $grouped[$timeKey]['days'][$ts['session_day']] = $matches->isNotEmpty() ? $matches->map(fn($m) => [
                'id' => $m->id,
                'subject' => $m->subject->name ?? '-',
                'teacher' => $m->teacher->userInformation->last_name ?? '-',
                'room' => $m->room->name ?? '-',
                'major_name' => $m->majorDegreeLevel->major->name ?? '-',
                'degree_level_name' => $m->majorDegreeLevel->degreeLevel->name ?? '-',
                'generation_name' => $m->generation->generations ?? '-',
                'year_level' => $m->year_level,
            ])->toArray() : null;
        }

        // ១. ទាញយក MajorDegreeLevel មកទុកសិន ដើម្បីកុំឱ្យ Query ច្រើនដង
        $majorDegree = $request->filled('major_degree_level_id')
            ? MajorDegreeLevel::with('major.department.faculty')->find($request->major_degree_level_id)
            : null;
        $faculty_name = $majorDegree?->major?->department?->faculty?->name ?? '-';


        return [
            'grouped' => $grouped,
            'filters' => [
                'major_name' => $request->filled('major_degree_level_id') ? MajorDegreeLevel::find($request->major_degree_level_id)?->major->name : '-',
                'academic_year_name' => ($request->academic_years_id || $request->academic_year_id) ? AcademicYear::find($request->academic_years_id ?? $request->academic_year_id)?->name : '-',
                'semester_name' => $request->semester_id ? Semester::find($request->semester_id)?->name : '-',
                'shift_name' => $request->shift_id ? StudyShift::find($request->shift_id)?->name : '-',
                'generation_name' => $request->generation_id ? AcademicYear::find($request->generation_id)?->generations : '-',
                'year_level' => $request->year_level ? $request->year_level : '-',
                'major_degree_level_name' => $request->major_degree_level_id ? MajorDegreeLevel::find($request->major_degree_level_id)?->degreeLevel->name : '-',
                'faculty_name' => $faculty_name,
                'show_details' => $request->boolean('show_details'),
                'teacher_name' => $request->filled('teacher_id') ? (Teacher::with('userInformation')->find($request->teacher_id)?->userInformation->first_name . ' ' . Teacher::with('userInformation')->find($request->teacher_id)?->userInformation->last_name) : null,
                'room_name' => $request->filled('room_id') ? Room::find($request->room_id)?->name : null,
            ],
            'exportedBy' => auth()->user()->name ?? auth()->user()->email,
            'date' => now()->format('d/m/Y'),
        ];
    }








    public function store(Request $request)
    {
        // ១. Validate ទិន្នន័យជាមុន
        $data = $request->validate([
            // 'major_id'         => 'required|exists:majors,id',
            'major_degree_level_id' => 'required|exists:major_degree_levels,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'time_slots_id' => 'required|exists:time_slots,id',
            'room_id' => 'required|exists:rooms,id',
            'teacher_id' => 'required|exists:teachers,id',
            'semester_id' => 'required|exists:semesters,id',
            'subject_id' => 'required|exists:subjects,id', // គួរតែមាន Subject ផង
            'shift_id' => 'required|exists:study_shifts,id',
            'batch' => 'nullable|integer',
            'year_level' => 'required|in:1,2,3,4',
            'generation_id' => 'required|exists:academic_years,id',
        ]);

        // ១.១ ឆែក ម៉ោងសិក្សា ត្រូវតែស្ថិតក្នុងវេនសិក្សាដែលបានជ្រើសរើស
        $timeSlot = TimeSlot::find($data['time_slots_id']);
        if ($timeSlot && $timeSlot->shift_id != $data['shift_id']) {
            return back()->withErrors([
                'shift_id' => 'ម៉ោងសិក្សានេះមិនស្ថិតក្នុងវេនសិក្សាដែលបានជ្រើសរើសទេ!'
            ]);
        }

        # ឆែក គ្រូមិនមាន ម៉ោងបង្រៀន
        $hasTeachingTime = TeacherTeachingTime::where(
            'teacher_id',
            $data['teacher_id']
        )
            ->where('time_slot_id', $data['time_slots_id'])
            ->exists();

        if (!$hasTeachingTime) {
            return back()->withErrors([
                'teacher_id' => 'គ្រូមិនមាន teaching time'
            ]);
        }


        # ឆែក គ្រូមិនមាន មុខវិជ្ជានេះ

        $teacherCanTeach = \DB::table('subject_teacher')
            ->where('teacher_id', $data['teacher_id'])
            ->where('subject_id', $data['subject_id'])
            ->exists();
        if (!$teacherCanTeach) {
            return back()->withErrors([
                'subject_id' => 'គ្រូនេះមិនត្រូវបានកំណត់ឲ្យបង្រៀនមុខវិជ្ជានេះទេ'
            ]);
        }



        # ឆែក បន្ទប់មាន គេរៀន
        $roomBusy = Timetable::where('time_slots_id', $data['time_slots_id'])
            ->where('academic_year_id', $data['academic_year_id'])
            ->where('semester_id', $data['semester_id'])
            ->where('shift_id', $data['shift_id'])
            ->where('room_id', $data['room_id'])
            ->where(function ($q) use ($data) {
                $q->where('teacher_id', '!=', $data['teacher_id'])
                    ->orWhere('subject_id', '!=', $data['subject_id'])
                    ->orWhere('year_level', '!=', $data['year_level']);
            })
            ->exists();
        if ($roomBusy) {
            return back()->withErrors(['room_id' => 'បន្ទប់នេះមានគេរៀនហើយ!']);
        }


        # ឆែក គ្រូមិនមាន ម៉ោងបង្រៀន
        $teacherBusy = Timetable::where('time_slots_id', $data['time_slots_id'])
            ->where('teacher_id', $data['teacher_id'])
            ->where('academic_year_id', $data['academic_year_id'])
            ->where('semester_id', $data['semester_id'])
            ->where('shift_id', $data['shift_id'])
            ->where(function ($q) use ($data) {
                $q->where('room_id', '!=', $data['room_id'])
                    ->orWhere('subject_id', '!=', $data['subject_id'])
                    ->orWhere('year_level', '!=', $data['year_level']);
            })
            ->exists();
        if ($teacherBusy) {
            return back()->withErrors([
                'teacher_id' => 'លោកគ្រូ/អ្នកគ្រូនេះ ជាប់ម៉ោងបង្រៀនហើយ!'
            ]);
        }




        # ឆែក ក្រុមសិស្សមិនមាន ម៉ោងបង្រៀន
        $classBusy = Timetable::where('time_slots_id', $data['time_slots_id'])
            ->where('academic_year_id', $data['academic_year_id'])
            ->where('semester_id', $data['semester_id'])
            ->where('year_level', $data['year_level'])
            ->where('generation_id', $data['generation_id'])
            ->where('shift_id', $data['shift_id'])
            ->where('major_degree_level_id', $data['major_degree_level_id']) // ថែម major បើចង់ឱ្យកាន់តែច្បាស់

            // ->where('major_id',         $data['major_id']) // ថែម major បើចង់ឱ្យកាន់តែច្បាស់
            ->exists();
        if ($classBusy) {
            return back()->withErrors(['major_degree_level_id' => 'សិស្សក្រុមនេះ (ឆ្នាំទី/ជំនាន់/ឆមាស) មានម៉ោងរៀនរួចហើយ!']);
        }



        Timetable::create($data);
        return back()->with('success', 'បញ្ចូលកាលវិភាគជោគជ័យ!');

    }



    public function update(Request $request, $id)
    {
        $timetable = Timetable::findOrFail($id);

        $data = $request->validate([
            'major_degree_level_id' => 'required|exists:major_degree_levels,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'time_slots_id' => 'required|exists:time_slots,id',
            'room_id' => 'required|exists:rooms,id',
            'teacher_id' => 'required|exists:teachers,id',
            'semester_id' => 'required|exists:semesters,id',
            'subject_id' => 'required|exists:subjects,id',
            'shift_id' => 'required|exists:study_shifts,id',
            'year_level' => 'required|in:1,2,3,4',
            'generation_id' => 'required|exists:academic_years,id',
        ]);

        // ១.១ ឆែក ម៉ោងសិក្សា ត្រូវតែស្ថិតក្នុងវេនសិក្សាដែលបានជ្រើសរើស
        $timeSlot = TimeSlot::find($data['time_slots_id']);
        if ($timeSlot && $timeSlot->shift_id != $data['shift_id']) {
            return response()->json(['message' => 'ម៉ោងសិក្សានេះមិនស្ថិតក្នុងវេនសិក្សាដែលបានជ្រើសរើសទេ!'], 422);
        }

        // ឆែក គ្រូមិនមាន មុខវិជ្ជានេះ
        $teacherCanTeach = \DB::table('subject_teacher')
            ->where('teacher_id', $data['teacher_id'])
            ->where('subject_id', $data['subject_id'])
            ->exists();
        if (!$teacherCanTeach) {
            return response()->json(['message' => 'គ្រូនេះមិនត្រូវបានកំណត់ឲ្យបង្រៀនមុខវិជ្ជានេះទេ'], 422);
        }

        // ឆែក បន្ទប់មាន គេរៀន
        $roomBusy = Timetable::where('id', '!=', $id)
            ->where('time_slots_id', $data['time_slots_id'])
            ->where('academic_year_id', $data['academic_year_id'])
            ->where('semester_id', $data['semester_id'])
            ->where('shift_id', $data['shift_id'])
            ->where('room_id', $data['room_id'])
            ->where(function ($q) use ($data) {
                $q->where('teacher_id', '!=', $data['teacher_id'])
                    ->orWhere('subject_id', '!=', $data['subject_id'])
                    ->orWhere('year_level', '!=', $data['year_level']);
            })
            ->exists();
        if ($roomBusy) {
            return response()->json(['message' => 'បន្ទប់នេះមានគេរៀនហើយ!'], 422);
        }

        // ឆែក គ្រូមិនមាន ម៉ោងបង្រៀន
        $teacherBusy = Timetable::where('id', '!=', $id)
            ->where('time_slots_id', $data['time_slots_id'])
            ->where('teacher_id', $data['teacher_id'])
            ->where('academic_year_id', $data['academic_year_id'])
            ->where('semester_id', $data['semester_id'])
            ->where('shift_id', $data['shift_id'])
            ->where(function ($q) use ($data) {
                $q->where('room_id', '!=', $data['room_id'])
                    ->orWhere('subject_id', '!=', $data['subject_id'])
                    ->orWhere('year_level', '!=', $data['year_level']);
            })
            ->exists();
        if ($teacherBusy) {
            return response()->json(['message' => 'លោកគ្រូ/អ្នកគ្រូនេះ ជាប់ម៉ោងបង្រៀនហើយ!'], 422);
        }

        // ឆែក ក្រុមសិស្សមិនមាន ម៉ោងបង្រៀន
        $classBusy = Timetable::where('id', '!=', $id)
            ->where('time_slots_id', $data['time_slots_id'])
            ->where('academic_year_id', $data['academic_year_id'])
            ->where('semester_id', $data['semester_id'])
            ->where('year_level', $data['year_level'])
            ->where('generation_id', $data['generation_id'])
            ->where('shift_id', $data['shift_id'])
            ->where('major_degree_level_id', $data['major_degree_level_id'])
            ->exists();
        if ($classBusy) {
            return response()->json(['message' => 'សិស្សក្រុមនេះ (ឆ្នាំទី/ជំនាន់/ឆមាស) មានម៉ោងរៀនរួចហើយ!'], 422);
        }

        $timetable->update($data);
        return back()->with('success', 'ធ្វើបច្ចុប្បន្នភាពរួចរាល់!');
    }

    public function destroy($id)
    {
        Timetable::findOrFail($id)->delete();
        return back()->with('success', 'deleted');
    }








    public function bulkUpdate(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:timetables,id',
            'field' => 'required|in:subject_id,teacher_id,room_id,time_slots_id',
            'value' => 'required|integer'
        ]);

        $ids = $data['ids'];
        $field = $data['field'];
        $value = $data['value'];

        $timetables = Timetable::whereIn('id', $ids)->get();
        $errors = [];

        foreach ($timetables as $t) {
            // Pre-validation for each record to avoid conflicts
            $checkData = [
                'time_slots_id' => $field === 'time_slots_id' ? $value : $t->time_slots_id,
                'academic_year_id' => $t->academic_year_id,
                'semester_id' => $t->semester_id,
                'shift_id' => $t->shift_id,
                'room_id' => $field === 'room_id' ? $value : $t->room_id,
                'teacher_id' => $field === 'teacher_id' ? $value : $t->teacher_id,
                'subject_id' => $field === 'subject_id' ? $value : $t->subject_id,
                'year_level' => $t->year_level,
            ];

            // ឆែក បន្ទប់មាន គេរៀន (Optimized logic)
            $roomBusy = Timetable::whereNotIn('id', $ids)
                ->where('time_slots_id', $checkData['time_slots_id'])
                ->where('academic_year_id', $checkData['academic_year_id'])
                ->where('semester_id', $checkData['semester_id'])
                ->where('shift_id', $checkData['shift_id'])
                ->where('room_id', $checkData['room_id'])
                ->where(function ($q) use ($checkData) {
                    $q->where('teacher_id', '!=', $checkData['teacher_id'])
                        ->orWhere('subject_id', '!=', $checkData['subject_id'])
                        ->orWhere('year_level', '!=', $checkData['year_level']);
                })
                ->exists();

            if ($roomBusy) {
                $errors[] = "បន្ទប់កាលវិភាគ ID #{$t->id} មានបញ្ហាជាន់គ្នាជាមួយបន្ទប់។";
                continue;
            }

            // ឆែក គ្រូជាប់ម៉ោង
            $teacherBusy = Timetable::whereNotIn('id', $ids)
                ->where('time_slots_id', $checkData['time_slots_id'])
                ->where('teacher_id', $checkData['teacher_id'])
                ->where('academic_year_id', $checkData['academic_year_id'])
                ->where('semester_id', $checkData['semester_id'])
                ->where('shift_id', $checkData['shift_id'])
                ->where(function ($q) use ($checkData) {
                    $q->where('room_id', '!=', $checkData['room_id'])
                        ->orWhere('subject_id', '!=', $checkData['subject_id'])
                        ->orWhere('year_level', '!=', $checkData['year_level']);
                })
                ->exists();

            if ($teacherBusy) {
                $errors[] = "កាលវិភាគ ID #{$t->id} មានបញ្ហាជាន់ម៉ោងលោកគ្រូ/អ្នកគ្រូ។";
                continue;
            }

            $t->update([$field => $value]);
        }

        if (count($errors) > 0) {
            if ($request->wantsJson()) {
                return response()->json(['message' => implode(' ', $errors)], 422);
            }
            return back()->with('error', implode(' ', $errors));
        }

        if ($request->wantsJson()) {
            return response()->json(['message' => 'ធ្វើបច្ចុប្បន្នភាពរួចរាល់!']);
        }

        return back()->with('success', 'ធ្វើបច្ចុប្បន្នភាពរួចរាល់!');
    }

    public function bulkDelete(Request $request)
    {
        $query = Timetable::query();

        // 1. Mandatory Safeguards: Must have at least Academic Year and Semester
        if (!$request->filled('academic_years_id') && !$request->filled('academic_year_id')) {
            return back()->with('error', 'សូមជ្រើសរើសឆ្នាំសិក្សាជាមុនសិន!');
        }
        if (!$request->filled('semester_id')) {
            return back()->with('error', 'សូមជ្រើសរើសឆមាសជាមុនសិន!');
        }

        // 2. Apply Filters
        $academicYearId = $request->academic_years_id ?? $request->academic_year_id;
        $query->where('academic_year_id', $academicYearId)
            ->where('semester_id', $request->semester_id);

        if ($request->filled('generation_id')) {
            $query->where('generation_id', $request->generation_id);
        }
        if ($request->filled('major_degree_level_id')) {
            $query->where('major_degree_level_id', $request->major_degree_level_id);
        }
        if ($request->filled('year_level')) {
            $query->where('year_level', $request->year_level);
        }
        if ($request->filled('shift_id')) {
            $query->where('shift_id', $request->shift_id);
        }
        if ($request->filled('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }
        if ($request->filled('room_id')) {
            $query->where('room_id', $request->room_id);
        }
        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        // 3. Perform Deletion
        $count = $query->count();
        if ($count === 0) {
            return back()->with('info', 'មិនមានទិន្នន័យសម្រាប់លុបតាមលក្ខខណ្ឌដែលអ្នកបានជ្រើសរើសឡើយ!');
        }

        $query->delete();

        return back()->with('success', "បានលុបទិន្នន័យចំនួន {$count} ជោគជ័យ!");
    }

    public function publicIndex(Request $request)
    {
        $selectedAcademicYearId = $request->input('academic_years_id') ?? $request->input('academic_year_id');
        if (!$selectedAcademicYearId) {
            $selectedAcademicYearId = AcademicYear::latest('id')->value('id');
        }

        $options = [
            'major_degree_levels' => MajorDegreeLevel::with(['major:id,name', 'degreeLevel:id,name'])->get(['id', 'major_id', 'degree_level_id']),
            'academic_years' => AcademicYear::latest('id')->get(['id', 'name', 'generations']),
            'shifts' => StudyShift::select('id', 'name')->get(),
            'rooms' => Room::select('id', 'name')->get(),
            'teachers' => Teacher::with('userInformation:id,first_name,last_name')->get()->map(fn($t) => [
                'id' => $t->id,
                'name' => $t->userInformation->first_name . ' ' . $t->userInformation->last_name,
            ]),
            'semesters' => Semester::where('academic_year_id', $selectedAcademicYearId)->select('id', 'name')->get(),
        ];

        $grouped = [];
        $timeSlots = TimeSlot::orderBy('session_time_start')
            ->when($request->shift_id, fn($q, $v) => $q->where('shift_id', $v))
            ->get()
            ->map(fn($ts) => [
                'id' => $ts->id,
                'session_day' => trim($ts->session_day),
                'session_time_start' => substr($ts->session_time_start, 0, 5),
                'session_time_end' => substr($ts->session_time_end, 0, 5),
                'label' => trim($ts->label),
            ]);

        if ($this->hasSufficientFilters($request)) {
            $timetables = Timetable::with(['majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'teacher.userInformation', 'room:id,name', 'subject:id,name', 'timeSlot', 'generation'])
                ->filter($request->all())
                ->get();

            foreach ($timeSlots as $ts) {
                $timeKey = $ts['session_time_start'] . ' - ' . $ts['session_time_end'];
                if (!isset($grouped[$timeKey])) {
                    $grouped[$timeKey] = ['time' => $timeKey, 'days' => []];
                }

                $matches = $timetables->filter(fn($t) => $t->time_slots_id == $ts['id'])->values();

                $grouped[$timeKey]['days'][$ts['session_day']] = $matches->isNotEmpty() ? $matches->map(fn($m) => [
                    'id' => $m->id,
                    'subject' => $m->subject->name ?? '-',
                    'teacher' => $m->teacher->userInformation->last_name ?? '-',
                    'room' => $m->room->name ?? '-',
                    'major_name' => $m->majorDegreeLevel->major->name ?? '-',
                    'degree_level_name' => $m->majorDegreeLevel->degreeLevel->name ?? '-',
                    'generation_name' => $m->generation->generations ?? '-',
                    'year_level' => $m->year_level,
                ])->toArray() : null;
            }
        }

        return Inertia::render('Educational/timetables/PublicTimetable', [
            'grouped' => $grouped,
            'timeSlots' => $timeSlots,
            'options' => $options,
            'filters' => array_merge($request->all(), [
                'academic_years_id' => (int) $selectedAcademicYearId,
            ]),
        ]);
    }

    public function downloadZip(Request $request)
    {
        $selectedAcademicYearId = $request->input('academic_years_id') ?? $request->input('academic_year_id');
        $semesterId = $request->input('semester_id');

        if (!$selectedAcademicYearId || !$semesterId) {
            return back()->with('error', 'សូមជ្រើសរើសឆ្នាំសិក្សា និងឆមាសសិន!');
        }

        $groups = Timetable::where('academic_year_id', $selectedAcademicYearId)
            ->where('semester_id', $semesterId)
            ->select('year_level', 'generation_id', 'major_degree_level_id', 'shift_id')
            ->distinct()
            ->with(['generation', 'majorDegreeLevel.major', 'majorDegreeLevel.degreeLevel', 'shift'])
            ->get();

        if ($groups->isEmpty()) {
            return back()->with('error', 'មិនមានទិន្នន័យកាលវិភាគសម្រាប់ឆ្នាំសិក្សានេះទេ!');
        }

        // 1. Create a truly temporary file
        $zipFileName = 'timetables_' . now()->format('Ymd_His') . '.zip';
        $zipPath = tempnam(sys_get_temp_dir(), 'zip');
        
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== TRUE) {
            return back()->with('error', 'Could not create ZIP file.');
        }

        // Shared config for mPDF
        $mpdfConfig = [
            'mode' => 'utf-8', 'format' => 'A4-L', 'margin_top' => 5, 'margin_bottom' => 5,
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

        foreach ($groups as $group) {
            try {
                $subData = $this->prepareExportData(new Request([
                    'academic_years_id' => $selectedAcademicYearId,
                    'semester_id' => $semesterId,
                    'year_level' => $group->year_level,
                    'generation_id' => $group->generation_id,
                    'major_degree_level_id' => $group->major_degree_level_id,
                    'shift_id' => $group->shift_id,
                    'show_details' => true,
                ]));

                $mpdf = new \Mpdf\Mpdf($mpdfConfig);
                $html = view('educational.timetable.timetable_pdf', $subData)->render();
                $mpdf->WriteHTML($html);
                $pdfContent = $mpdf->Output('', 'S');

                $yearDir = "Year " . $group->year_level;
                $genDir = $group->generation->generations ?? "Gen " . $group->generation_id;
                $majorDir = ($group->majorDegreeLevel->major->name ?? 'Unknown') . " - " . ($group->majorDegreeLevel->degreeLevel->name ?? '');
                $shiftFile = ($group->shift->name ?? 'Shift') . ".pdf";

                $zip->addFromString("$yearDir/$genDir/$majorDir/$shiftFile", $pdfContent);
                
                unset($mpdf, $html, $pdfContent); 
            } catch (\Exception $e) {
                // Skip problematic ones
                continue;
            }
        }

        $zip->close();

        // 2. Clear any accidental output in the buffers (CRITICAL for ZIP integrity)
        while (ob_get_level()) {
            ob_end_clean();
        }

        if (!file_exists($zipPath) || filesize($zipPath) === 0) {
            return back()->with('error', 'Failed to generate ZIP.');
        }

        return response()->download($zipPath, $zipFileName, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="' . $zipFileName . '"',
        ])->deleteFileAfterSend(true);
    }
}
