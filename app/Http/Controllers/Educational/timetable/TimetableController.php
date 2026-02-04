<?php

namespace App\Http\Controllers\Educational\timetable;

use App\Models\Educational\{ TimeSlot,Teacher, TeacherTeachingTime, AcademicYear, MajorDegreeLevel, Timetable, StudyShift, Semester, Subject};

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Educational\RoomManagement\Room;
use Inertia\Inertia;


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





    private function applyFilters($query, Request $request)
    {

        
        return $query
            ->when($request->major_degree_level_id, fn($q, $v) => $q->where('major_degree_level_id', $v))

            ->when($request->academic_year_id, fn($q, $v) => $q->where('academic_year_id', $v))

            ->when($request->batch, fn($q, $v) => $q->where('batch', $v))

            ->when(
                $request->shift_id,
                fn($q, $v) =>
                $q->whereHas('timeSlot', fn($t) => $t->where('shift_id', $v))
            )


            ->when($request->year_level, fn($q, $v) => $q->where('year_level', $v))
            ->when($request->generation_id, fn($q, $v) => $q->where('generation_id', $v))
            ->when($request->teacher_id, fn($q, $v) => $q->where('teacher_id', $v))
            ->when($request->room_id, fn($q, $v) => $q->where('room_id', $v))
            ->when($request->semester_id, fn($q, $v) => $q->where('semester_id', $v))
            ->when($request->day, fn($q, $v) => $q->whereHas('timeSlot', fn($t) => $t->where('session_day', $v)));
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
        $isResourceView = $request->filled(['academic_years_id', 'semester_id'])
            && ($request->filled('teacher_id') || $request->filled('room_id'));

        return $isClassView || $isResourceView;
    }


    // ===========================
    // 🔥 INDEX FUNCTION (CLEAN)
    // ===========================
    public function index(Request $request)
    {

        //  promission check
        $user = auth()->user();

        $teachers = [];


      if ($user->can('create_timetables')) {    
      $teachers = Teacher::with('userInformation:id,first_name,last_name')
        ->get()
        ->map(fn ($t) => [
            'id' => $t->id,
            'name' => $t->userInformation->first_name . ' ' . $t->userInformation->last_name,
        ]);
      }else{
        $teacher_id = $user->teacher->id ?? null;


        if ($teacher_id) {

        $teachers = Teacher::with('userInformation:id,first_name,last_name')
        ->where('id', $teacher_id)
        ->get()
        ->map(fn ($t) => [
            'id' => $t->id,
            'name' => $t->userInformation->first_name . ' ' . $t->userInformation->last_name,
        ]);
        }else{
            $teachers = [];
        }

      } 





        // 4. Dropdown Options (Compact)
        $options = [

            'major_degree_levels' => MajorDegreeLevel::with([
                'major:id,name',
                'degreeLevel:id,name'
            ])
                ->get(['id', 'major_id', 'degree_level_id']),

        
            'teachers' => $teachers,
            

            'rooms'     => Room::select('id', 'name')->get(),
            'academic_years' => AcademicYear::latest('id')->get(['id', 'name', 'generations']),
            // 'generations' => Generation::latest('id')->get(['id', 'name']),
            'shifts' => StudyShift::select('id', 'name_kh')->get(),
            'subjects' => Subject::select('id', 'name')->get(),

        ];

        $selectedAcademicYearId = $request->input('academic_years_id');
        if (!$selectedAcademicYearId) { // if not id usedlst id
            $selectedAcademicYearId = AcademicYear::latest('id')->value('id');
        }


        // options semesters fillter find semester have yaer id if not  
        $options['semesters'] = Semester::where('academic_year_id', $selectedAcademicYearId)->select('id', 'name')->get();



        $grouped = [];
        $timeSlots = TimeSlot::orderBy('session_time_start')
            ->when(
                $request->shift_id,
                fn($q, $v) => $q->where('shift_id', $v))->get()
            ->map(function ($ts) {
                return [
                    'id' => $ts->id,
                    'session_day' => trim($ts->session_day),
                    'session_time_start' => substr($ts->session_time_start, 0, 5),
                    'session_time_end' => substr($ts->session_time_end, 0, 5),
                    'label' => trim($ts->label),
                ];
            });

        if ($this->hasSufficientFilters($request)) {

            $Query = Timetable::with([
                'majorDegreeLevel',
                // 'major:id,name',
                'teacher.userInformation',
                    'room:id,name',
                    'subject:id,name',
                    'timeSlot',
                ]);
            $timetables = $this->applyFilters($Query, $request)->get();
            foreach ($timeSlots as $ts) {
                    $timeKey = $ts['session_time_start'] . ' - ' . $ts['session_time_end'];
                    // Initialize row if not exists
                    if (!isset($grouped[$timeKey])) { $grouped[$timeKey] = ['time' => $timeKey, 'days' => []];}
                    $matched = $timetables->first(fn($t) => $t->time_slots_id == $ts['id']);
                    $grouped[$timeKey]['days'][$ts['session_day']] = $matched ? [
                        'id' => $matched->id,
                        'subject' => $matched->subject->name ?? '-',
                        'teacher' => $matched->teacher->userInformation->last_name ?? '-',
                        'room' => $matched->room->name ?? '-',
                    'time_slots_id' => $matched->time_slots_id,
                    'teacher_id' => $matched->teacher_id,
                        'room_id' => $matched->room_id,
                        'semester_id' => $matched->semester_id,
                    ] : null;
                }

}


 
        return Inertia::render('Educational/timetables/Index', [
            'grouped' => $grouped,

            'timeSlots' => $timeSlots,
            // Dropdowns
            'options'   => $options, // Pass as 'options' object
            'filters' => [
                'major_id'         => $request->input('major_id', null),
                'major_degree_level_id'         => $request->input('major_degree_level_id', null),
                'academic_year_id' => $request->input('academic_years_id', null),
                'academic_year_name' => $request->input('academic_years_id') ? AcademicYear::find($request->academic_years_id)?->name : '-',
                // semmer 
                'semester_id'      => $request->input('semester_id', null),
                'semester_name' => $request->input('semester_id') ? Semester::find($request->semester_id)?->name : '-',

                // វេនសិក្សារ
                'shift_id'         => $request->input('shift_id', null),
                'shift_name' => $request->input('shift_id') ? StudyShift::find($request->shift_id)?->name_kh : '-',

                // ជំនាន់
                'generation_id'    => $request->input('generation_id', null),
                'generation_name' => $request->input('generation_id') ? AcademicYear::find($request->generation_id)?->name : '-',

                // ឆ្នាំ
                'year_level'       => $request->input('year_level', null),
                // other 
                'subject_id'       => $request->input('subject_id', null),
                'teacher_id'       => $request->input('teacher_id', null),
                'room_id'          => $request->input('room_id', null),
                'time_slots_id'    => $request->input('time_slots_id', null),


            ],


        ]);
    }



    





    public function Pdf(Request $request)
    {
        $grouped = [];
        $timeSlots = TimeSlot::orderBy('session_time_start')
            ->get()
            ->map(function ($ts) {
                return [
                    'id' => $ts->id,
                    'session_day' => trim($ts->session_day),
                    'session_time_start' => substr($ts->session_time_start, 0, 5),
                    'session_time_end' => substr($ts->session_time_end, 0, 5),
                    'label' => trim($ts->label),
                ];
            });

        if ($this->hasSufficientFilters($request)) {
            $timetableQuery = Timetable::with([
            'teacher.userInformation',
            'room',
            'subject',
            'timeSlot',
        ]);
        $timetables = $this->applyFilters($timetableQuery, $request)->get();
        foreach ($timeSlots as $ts) {
            $timeKey = $ts['session_time_start'] . ' - ' . $ts['session_time_end'];

            if (!isset($grouped[$timeKey])) {
                $grouped[$timeKey] = [
                    'time' => $timeKey,
                    'days' => []
                ];
            }
            $matched = $timetables->first(
                fn($t) =>
                $t->time_slots_id == $ts['id']
                    && trim($t->timeSlot->session_day) === $ts['session_day']
            );

            $grouped[$timeKey]['days'][$ts['session_day']] = $matched ? [
                'id' => $matched->id,
                'subject' => $matched->subject->name ?? '-',
                'teacher' => $matched->teacher->userInformation->last_name ?? '-',
                'room' => $matched->room->name ?? '-',
            ] : null;
        }

}





        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_top' => 10,
            'margin_bottom' => 10,
            'fontDir' => array_merge((new \Mpdf\Config\ConfigVariables())->getDefaults()['fontDir'], [
                public_path('fonts'),
            ]),
            'fontdata' => (new \Mpdf\Config\FontVariables())->getDefaults()['fontdata'] + [
                'battambang' => [
                    'R' => 'KhmerOSbattambang.ttf',
                    'useOTL' => 0xFF,
                ],
                'muol' => [
                    'R' => 'KHMMOOL.TTF',
                    'useOTL' => 0xFF,
                ],
            ],
            'default_font' => 'battambang', // 🔥 កំណត់ឱ្យប្រើហ្វុនបាត់ដំបងជាគោល
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);


        


        // 3. Load Blade
        $html = view('educational.timetable.timetable_pdf', [
            'grouped' => $grouped,

            'filters' => [
                // major 
                'major_name' =>   $request->input('major_degree_level_id') ?  MajorDegreeLevel::find($request->major_degree_level_id)?->major->name : '-',
                'academic_year_id' => $request->input('academic_years_id', null),
                'academic_year_name' => $request->input('academic_years_id') ? AcademicYear::find($request->academic_years_id)?->name : '-',
                // semmer 
                'semester_id'      => $request->input('semester_id', null),
                'semester_name' => $request->input('semester_id') ? Semester::find($request->semester_id)?->name : '-',
                // វេនសិក្សារ
                'shift_id'         => $request->input('shift_id', null),
                'shift_name' => $request->input('shift_id') ? StudyShift::find($request->shift_id)?->name_kh : '-',
                // ជំនាន់
                'generation_id'    => $request->input('generation_id', null),
                'generation_name' => $request->input('generation_id') ? AcademicYear::find($request->generation_id)?->name : '-',
                // ឆ្នាំ
                'year_level'       => $request->input('year_level', null),
            ],
            // 'timetables' => $timetables
        ])->render();




        $fileName = 'timetable-' . now()->format('Ymd_His') . '.pdf';
        $mpdf->WriteHTML($html);
        return $mpdf->Output($fileName, 'I');
    }







    public function store(Request $request)
    {
        // ១. Validate ទិន្នន័យជាមុន
        $data = $request->validate([
            // 'major_id'         => 'required|exists:majors,id',
            'major_degree_level_id'         => 'required|exists:major_degree_levels,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'time_slots_id'    => 'required|exists:time_slots,id',
            'room_id'          => 'required|exists:rooms,id',
            'teacher_id'       => 'required|exists:teachers,id',
            'semester_id'      => 'required|exists:semesters,id',
            'subject_id'       => 'required|exists:subjects,id', // គួរតែមាន Subject ផង
            'shift_id'         => 'required|exists:study_shifts,id',
            'batch'            => 'nullable|integer',
            'year_level'       => 'required|in:1,2,3,4',
            'generation_id'    => 'required|exists:academic_years,id',

        ]);

        # ឆែក គ្រូមិនមាន ម៉ោងបង្រៀន
        $hasTeachingTime = TeacherTeachingTime::where(
            'teacher_id',
            $data['teacher_id'])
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
        if (! $teacherCanTeach) {
            return back()->withErrors([
                'subject_id' => 'គ្រូនេះមិនត្រូវបានកំណត់ឲ្យបង្រៀនមុខវិជ្ជានេះទេ'
            ]);
        }



        # ឆែក បន្ទប់មាន គេរៀន
        $roomBusy = Timetable::where('time_slots_id', $data['time_slots_id'])
            ->where('academic_year_id', $data['academic_year_id'])
            ->where('semester_id', $data['semester_id'])
            ->where('shift_id',    $data['shift_id'])
            ->where('room_id', $data['room_id'])
            ->exists();
        if ($roomBusy) {
            return back()->withErrors(['room_id' => 'បន្ទប់នេះមានគេរៀនហើយ!']);
        }


        # ឆែក គ្រូមិនមាន ម៉ោងបង្រៀន
        $teacherBusy = Timetable::where('time_slots_id', $data['time_slots_id'])
            ->where('teacher_id', $data['teacher_id'])
            ->where('academic_year_id', $data['academic_year_id'])
            ->where('semester_id', $data['semester_id'])
            ->where('shift_id',    $data['shift_id'])

            ->exists();
        if ($teacherBusy) {
            return back()->withErrors([
                'teacher_id' => 'លោកគ្រូ/អ្នកគ្រូនេះ ជាប់ម៉ោងបង្រៀនហើយ!'
            ]);
        }


        

        # ឆែក ក្រុមសិស្សមិនមាន ម៉ោងបង្រៀន
        $classBusy = Timetable::where('time_slots_id', $data['time_slots_id'])
            ->where('academic_year_id', $data['academic_year_id'])
            ->where('semester_id',      $data['semester_id'])
            ->where('year_level',       $data['year_level'])
            ->where('generation_id',    $data['generation_id'])
            ->where('shift_id',    $data['shift_id'])
            ->where('major_degree_level_id',         $data['major_degree_level_id']) // ថែម major បើចង់ឱ្យកាន់តែច្បាស់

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
        $timetable->update($request->all());
        return $timetable;
    }

    public function destroy($id)
    {
        Timetable::findOrFail($id)->delete();
        return response()->json(['message' => 'deleted']);
    }
}
