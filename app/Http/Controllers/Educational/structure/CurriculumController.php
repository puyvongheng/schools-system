<?php
namespace App\Http\Controllers\Educational\Structure;
use App\Http\Controllers\Controller;
use App\Models\Educational\{Curriculum,CurriculumSubject,Major,Subject,MajorDegreeLevel,AcademicYear
};

use App\Models\Educational\Semester;
use App\Models\Educational\Timetable\StudyShift;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
class CurriculumController extends Controller
{
    public function index(Request $request)
    {



        $majors = Major::with(['department'])->get();
        $academicYears = AcademicYear::orderBy('generations', 'desc')->get(); // Assuming 'latest' means most recent year
     
        $studyShifts = StudyShift::select('id', 'name')->get();
        $majorDegreeLevels = MajorDegreeLevel::with(['major', 'degreeLevel'])->get();

        // null = "show all" — do NOT auto-select the first major
        $selectedMajorId = $request->major_id ? (int)$request->major_id : null;

        $query = Curriculum::with([
            'subjects', 
            'majorDegreeLevel.major',
         'majorDegreeLevel.DegreeLevel',


             'academicYear', 
             'studyShift',
              'semester',
              'generation'
            ]);

    

        // Only filter by major when one is explicitly chosen
        if ($selectedMajorId) {
            $query->whereHas('majorDegreeLevel', function ($q) use ($selectedMajorId) {
                $q->where('major_id', $selectedMajorId);
            });
        }

        // Filter by specific degree-level when provided; otherwise skip auto-narrowing
        if ($request->major_degree_level_id) {
            $query->where('major_degree_level_id', $request->major_degree_level_id);
        }



        // Apply remaining filters (academic year, year level, semester, shift)
        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        } else {
            // Default to most recent academic year to keep results manageable
            if ($academicYears->isNotEmpty()) {
                $query->where('academic_year_id', $academicYears->last()->id);
            }
        }

        if ($request->year_level) {
            $query->where('year_level', $request->year_level);
        }

        if ($request->semester_id) {
            $query->where('semester_id', $request->semester_id);
        }

        if ($request->generation_id) {
            $query->where('generation_id', $request->generation_id);
        }

        if ($request->shift_id) {
            $query->where('shift_id', $request->shift_id);
        }

        $curriculums = $query->latest()->get();


        if ($request->academic_year_id) {
            $semesters = Semester::where('academic_year_id', $request->academic_year_id)->get();
        } else {
            $semesters = Semester::all();
        }



        // Load subjects with their major so the frontend can group by major/department
        if ($request->major_id) {
            $subjects = Subject::with('major')->where('major_id', $request->major_id)->get();
        } else {
            $subjects = Subject::with('major')->orderBy('major_id')->get();
        }

        $filters = $request->only([
            'major_id',
            'academic_year_id',
            'year_level',
            'semester_id',
            'shift_id',
            'major_degree_level_id',
            'generation_id',
        ]);

        // Keep selected major_id as-is (null = show all)
        $filters['major_id'] = $selectedMajorId;
        // Reflect the academic year that was actually applied
        if (!isset($filters['academic_year_id']) && $academicYears->isNotEmpty()) {
            $filters['academic_year_id'] = $academicYears->last()->id;
        }




        // Load recent activity logs
        $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'curriculum')
            ->with('causer')
            ->latest()
            ->take(20)
            ->get()
            ->map(fn($a) => [
                'id'          => $a->id,
                'description' => $a->description,
                'event'       => $a->event,
                'causer_name' => $a->causer?->name ?? $a->causer?->email ?? 'System',
                'subject_id'  => $a->subject_id,
                'properties'  => $a->properties,
                'created_at'  => $a->created_at?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Educational/Curriculum/Index', [
            'majors' => $majors,
            'academicYears' => $academicYears,
            'studyShifts' => $studyShifts,
            'semesters' => $semesters,
            'majorDegreeLevels' => $majorDegreeLevels,
            'selectedMajorId' => $selectedMajorId ? (int)$selectedMajorId : null,
            'curriculums' => $curriculums,
            'subjects' => $subjects,
            'filters' => $filters,
            'activities' => $activities,
        ]);

    }

    public function show(Curriculum $curriculum)
    {
        $curriculum->load([
            'subjects',
            'majorDegreeLevel.major',
            'majorDegreeLevel.degreeLevel',
            'academicYear',
            'studyShift',
            'semester',
            'generation',
        ]);

        // Load students enrolled in this curriculum
        $students = \App\Models\Educational\Student::whereHas('enrollments', function ($q) use ($curriculum) {
            $q->where('curriculum_id', $curriculum->id);
        })->with('userInformation')->get();

        return Inertia::render('Educational/Curriculum/Show', [
            'curriculum' => $curriculum,
            'students'   => $students,
        ]);
    }



    public function store(Request $request)
    {
        $validated = $request->validate([
            'major_id' => 'required|exists:majors,id',
            'major_degree_level_id' => 'nullable|exists:major_degree_levels,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'semester_id' => 'nullable|exists:semesters,id',
            'shift_id' => 'nullable|exists:study_shifts,id',
            'year_level' => 'required|integer|min:1|max:4',
            'name' => 'nullable|string|max:255',
            'price' => 'nullable|numeric|min:0',
            'max_students' => 'nullable|integer|min:0',
            'group' => 'nullable|max:255',
            'generation_id' => 'nullable|exists:academic_years,id',
        ]);

        $mdl_id = $validated['major_degree_level_id'];
        
        if (!$mdl_id) {
            $mdl = MajorDegreeLevel::where('major_id', $request->major_id)->first();
            if (!$mdl) {
                return back()->with('error', 'Major degree level configuration not found.');
            }
            $mdl_id = $mdl->id;
        }
        

        $semester = \App\Models\Educational\Semester::find($request->semester_id);



        // ទិន័យមិនអាចស្តួន
        $existingCurriculum = Curriculum::where('major_degree_level_id', $mdl_id)
            ->where('academic_year_id', $request->academic_year_id)
            ->where('semester_id', $request->semester_id)
            ->where('shift_id', $request->shift_id)
            ->where('year_level', $request->year_level)
            ->where('generation_id', $request->generation_id)
            ->first();

        if ($existingCurriculum) {
            return back()->with('error', 'Curriculum already exists.');
        }




        Curriculum::create([
            'major_degree_level_id' => $mdl_id,
            'academic_year_id' => $request->academic_year_id,
            'semester_id' => $request->semester_id,
            'shift_id' => $request->shift_id,
            'year_level' => $request->year_level,
            'name' => $request->name ?? "Year {$request->year_level} - " . ($semester?->name ?? 'New Block'),
            'price' => $request->price,
            'max_students' => $request->max_students,
            'group' => $request->group,
            'generation_id' => $request->generation_id,
        ]);

        return back()->with('success', 'Curriculum created successfully.');
    }



    public function update(Request $request, Curriculum $curriculum)
    {
        try {
            $validated = $request->validate([
                'academic_year_id' => 'nullable|exists:academic_years,id',
                'semester_id' => 'nullable|exists:semesters,id',
                'shift_id' => 'nullable|exists:study_shifts,id',
                'year_level' => 'sometimes|required|integer|min:1|max:6',
                'name' => 'nullable|string|max:255',
                'is_active' => 'boolean',
                'price' => 'nullable|numeric|min:0',
                'max_students' => 'nullable|integer|min:0',
                'group' => 'nullable|max:255',
                'generation_id' => 'nullable|exists:academic_years,id',
            ]);

            $curriculum->update($validated);

            return back()->with('success', 'Curriculum updated successfully.');
        } catch (\Exception $e) {
            \Log::error('Curriculum update error: ' . $e->getMessage(), [
                'exception' => $e,
                'curriculum_id' => $curriculum->id,
                'request_data' => $request->all()
            ]);
            
            return back()->with('error', 'Update Failed: ' . $e->getMessage());
        }
    }


    public function toggleStatus(Curriculum $curriculum)
        {
            $curriculum->update([
                'is_active' => !$curriculum->is_active
            ]);

            return back()->with('success', 'Status updated successfully.');
        }
        



    public function destroy(Curriculum $curriculum)
    {
        $curriculum->delete();
        return back()->with('success', 'Curriculum deleted successfully.');
    }


    public function addSubject(Request $request, Curriculum $curriculum)
    {
        // Support both multi-select array AND legacy single subject_id
        $request->validate([
            'subjects'            => 'nullable|array',
            'subjects.*.id'       => 'required|exists:subjects,id',
            'subjects.*.is_required' => 'nullable|boolean',
            'is_required'         => 'nullable|boolean',     // legacy single
            'subject_id'          => 'nullable|exists:subjects,id', // legacy single
            'order'               => 'nullable|integer',
        ]);

        // --- multi-subject path ---
        if ($request->has('subjects') && is_array($request->subjects)) {
            // Get IDs already attached so we don't duplicate
            $existing = $curriculum->subjects()->pluck('subjects.id')->toArray();
            $order    = $curriculum->subjects()->count();

            foreach ($request->subjects as $sub) {
                if (in_array($sub['id'], $existing)) continue;
                $curriculum->subjects()->attach($sub['id'], [
                    'is_required' => $sub['is_required'] ?? true,
                    'order'       => ++$order,
                ]);
            }
            return back()->with('success', 'Subjects added to curriculum.');
        }

        // --- legacy single-subject path ---
        $curriculum->subjects()->attach($request->subject_id, [
            'is_required' => $request->is_required ?? true,
            'order'       => $request->order ?? 0,
        ]);

        return back()->with('success', 'Subject added to curriculum.');
    }


    public function removeSubject(Request $request, Curriculum $curriculum, $subjectId)
    {
        $curriculum->subjects()->detach($subjectId);
        return back()->with('success', 'Subject removed from curriculum.');
    }


    /**
     * Clone/Duplicate an existing curriculum (with all its subjects).
     */
    public function clone(Request $request, Curriculum $curriculum)
    {
        $request->validate([
            'year_level'       => 'nullable|integer|min:1|max:6',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'semester_id'      => 'nullable|exists:semesters,id',
            'shift_id'         => 'nullable|exists:study_shifts,id',
            'name'             => 'nullable|string|max:255',
            'copy_subjects'    => 'nullable|boolean',
            'price'            => 'nullable|numeric|min:0',
            'max_students'     => 'nullable|integer|min:0',
            'group'            => 'nullable|max:255',
            'generation_id'    => 'nullable|exists:academic_years,id',
        ]);

        DB::transaction(function () use ($request, $curriculum) {
            $newCurriculum = $curriculum->replicate();

            // Apply user-provided overrides (fall back to source values)
            $newCurriculum->year_level       = $request->input('year_level',       $curriculum->year_level);
            $newCurriculum->academic_year_id = $request->input('academic_year_id', $curriculum->academic_year_id);
            $newCurriculum->semester_id      = $request->input('semester_id',      $curriculum->semester_id);
            $newCurriculum->shift_id         = $request->input('shift_id',         $curriculum->shift_id);
            $newCurriculum->name             = $request->input('name')
                                                ?: ($curriculum->name . ' (Copy)');
            $newCurriculum->price            = $request->input('price', $curriculum->price);
            $newCurriculum->max_students     = $request->input('max_students', $curriculum->max_students);
            $newCurriculum->group            = $request->input('group', $curriculum->group);
            $newCurriculum->generation_id    = $request->input('generation_id', $curriculum->generation_id);
            $newCurriculum->is_active        = false;
            $newCurriculum->save();

            // Copy subjects only when requested
            if ($request->boolean('copy_subjects', true)) {
                foreach ($curriculum->subjects as $subject) {
                    $newCurriculum->subjects()->attach($subject->id, [
                        'is_required' => $subject->pivot->is_required,
                        'order'       => $subject->pivot->order,
                    ]);
                }
            }
        });

        return back()->with('success', 'Curriculum cloned successfully.');
    }


    /**
     * Bulk Insert: create multiple curriculum blocks in one request.
     * Payload: { items: [{ major_degree_level_id, academic_year_id, semester_id, shift_id, year_level, name }] }
     */
    public function bulkStore(Request $request)
    {
        $request->validate([
            'major_id'          => 'required|exists:majors,id',
            'items'             => 'required|array|min:1',
            'items.*.year_level'=> 'required|integer|min:1|max:6',
            'items.*.semester_id' => 'nullable|exists:semesters,id',
            'items.*.shift_id'  => 'nullable|exists:study_shifts,id',
            'items.*.academic_year_id' => 'nullable|exists:academic_years,id',
            'items.*.major_degree_level_id' => 'nullable|exists:major_degree_levels,id',
            'items.*.name'      => 'nullable|string|max:255',
            'items.*.price'     => 'nullable|numeric|min:0',
            'items.*.max_students' => 'nullable|integer|min:0',
            'items.*.group'     => 'nullable|max:255',
            'items.*.generation_id' => 'nullable|exists:academic_years,id',
        ]);

        $created  = 0;
        $skipped  = 0;
        $defaultMdl = MajorDegreeLevel::where('major_id', $request->major_id)->first();

        DB::transaction(function () use ($request, $defaultMdl, &$created, &$skipped) {
            foreach ($request->items as $item) {
                $mdl_id = $item['major_degree_level_id'] ?? $defaultMdl?->id;
                if (!$mdl_id) { $skipped++; continue; }
                $exists = Curriculum::where('major_degree_level_id', $mdl_id)
                    ->where('academic_year_id', $item['academic_year_id'] ?? null)
                    ->where('semester_id',      $item['semester_id']      ?? null)
                    ->where('shift_id',         $item['shift_id']         ?? null)
                    ->where('year_level',       $item['year_level'])
                    ->where('generation_id',    $item['generation_id']    ?? null)
                    ->exists();

                if ($exists) { $skipped++; continue; }

                $semester = \App\Models\Educational\Semester::find($item['semester_id'] ?? null);
                Curriculum::create([
                    'major_degree_level_id' => $mdl_id,
                    'academic_year_id'      => $item['academic_year_id'] ?? null,
                    'semester_id'           => $item['semester_id']      ?? null,
                    'shift_id'              => $item['shift_id']         ?? null,
                    'year_level'            => $item['year_level'],
                    'name'                  => $item['name'] ?? "Year {$item['year_level']} - " . ($semester?->name ?? 'Block'),
                    'price'                 => $item['price'] ?? null,
                    'max_students'          => $item['max_students'] ?? null,
                    'group'                 => $item['group'] ?? null,
                    'generation_id'         => $item['generation_id'] ?? null,
                ]);
                $created++;
            }
        });

        return back()->with('success', "Created {$created} curriculum(s). Skipped {$skipped} duplicate(s).");
    }


    /**
     * Return curriculums as JSON (used by /educational/curriculums/json route).
     */
    public function pdf(Request $request)
    {
        $data = $this->prepareExportData($request);
        return $this->generatePdfContent($data, 'curriculum_report.pdf', 'I');
    }

    public function zip(Request $request)
    {
        if (!class_exists('ZipArchive')) {
            return back()->with('error', 'មុខងារនេះតម្រូវឱ្យបើក PHP Zip Extension។ សូមបើក php.ini រួចដកសញ្ញា (;) ចេញពី extension=zip ហើយ Restart Server បន្ទាប់មកសាកល្បងម្ដងទៀត។ (The ZipArchive class is missing. Please enable the "zip" extension in your php.ini file.)');
        }

        $request->merge(['report_type' => 'year']); // Force grouping by year
        $data = $this->prepareExportData($request);
        
        $groupedData = $data['curriculums']->groupBy(fn($c) => $c->academicYear->name ?? 'Other');

        $zip = new \ZipArchive();
        $zipFileName = 'curriculums_' . now()->format('Ymd_His') . '.zip';
        $zipPath = storage_path('app/public/' . $zipFileName);

        if ($zip->open($zipPath, \ZipArchive::CREATE) !== TRUE) {
            return back()->with('error', 'Could not create ZIP file.');
        }

        foreach ($groupedData as $yearName => $items) {
            $pdfData = $data;
            $pdfData['curriculums'] = $items;
            $pdfData['groupedData'] = null; // Flat list for individual files
            $pdfData['reportType'] = 'current';
            $pdfData['academicYear'] = $items->first()->academicYear;

            $pdfContent = $this->generatePdfContent($pdfData, '', 'S');
            $zip->addFromString("ឆ្នាំសិក្សា {$yearName}.pdf", $pdfContent);
        }

        $zip->close();

        return response()->download($zipPath)->deleteFileAfterSend(true);
    }

    private function generatePdfContent($data, $filename = 'document.pdf', $outputMode = 'I')
    {
        $html = view('Educational.pdf.curriculums', $data)->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_top' => 15,
            'margin_bottom' => 15,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => [
                    'R' => 'KhmerOSbattambang.ttf',
                    'useOTL' => 0xFF,
                ],
                'muol' => [
                    'R' => 'KHMMOOL.TTF',
                    'useOTL' => 0xFF,
                ],
            ],
        ]);

        $mpdf->WriteHTML($html);
        return $mpdf->Output($filename, $outputMode);
    }

    public function excel(Request $request)
    {
        $data = $this->prepareExportData($request);
        $html = view('Educational.pdf.curriculums', $data)->render();

        $filename = 'curriculums_' . now()->format('Ymd_His') . '.xls';
        return response("\xEF\xBB\xBF" . $html)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', "attachment; filename=\"$filename\"")
            ->header('Cache-Control', 'max-age=0');
    }

    private function prepareExportData(Request $request)
    {
        $reportType = $request->input('report_type', 'current');
        
        $query = Curriculum::with([
            'subjects',
            'majorDegreeLevel.major',
            'majorDegreeLevel.degreeLevel',
            'academicYear',
            'studyShift',
            'semester',
            'generation'
        ]);

        // If specific report types are requested, we might broaden the query
        if ($reportType === 'current') {
            if ($request->major_id) {
                $query->whereHas('majorDegreeLevel', fn($q) => $q->where('major_id', $request->major_id));
            }
            if ($request->academic_year_id) {
                $query->where('academic_year_id', $request->academic_year_id);
            }
        } elseif ($reportType === 'major') {
            // If report by major, and no major selected, we get all active curricula
            if ($request->major_id) {
                $query->whereHas('majorDegreeLevel', fn($q) => $q->where('major_id', $request->major_id));
            }
        } elseif ($reportType === 'year') {
            if ($request->academic_year_id) {
                $query->where('academic_year_id', $request->academic_year_id);
            }
        }

        // Apply remaining active filters
        if ($request->major_degree_level_id) {
            $query->where('major_degree_level_id', $request->major_degree_level_id);
        }
        if ($request->year_level) {
            $query->where('year_level', $request->year_level);
        }
        if ($request->semester_id) {
            $query->where('semester_id', $request->semester_id);
        }
        if ($request->shift_id) {
            $query->where('shift_id', $request->shift_id);
        }

        $curriculums = $query->latest()->get();

        if ($reportType === 'analytics') {
            foreach ($curriculums as $cur) {
                // Fetch student enrollments for this curriculum
                $enrollments = \App\Models\Educational\StudentEnrollment::where('curriculum_id', $cur->id)
                    ->with('student.userInformation')
                    ->get();

                $cur->student_count = $enrollments->count();
                $cur->male_count = $enrollments->filter(function($e) {
                    $g = $e->student->userInformation->gender ?? '';
                    return in_array($g, ['Male', 'ប្រុស']);
                })->count();
                $cur->female_count = $enrollments->filter(function($e) {
                    $g = $e->student->userInformation->gender ?? '';
                    return in_array($g, ['Female', 'ស្រី']);
                })->count();

                // Paid students (assuming status 'active' or similar means paid/enrolled)
                $cur->paid_count = $enrollments->where('status', 'active')->count();

                // Has Timetable?
                $cur->has_timetable = \App\Models\Educational\Timetable::where([
                    'academic_year_id'      => $cur->academic_year_id,
                    'major_degree_level_id' => $cur->major_degree_level_id,
                    'shift_id'              => $cur->shift_id,
                    'year_level'              => $cur->year_level,
                    'semester_id'           => $cur->semester_id,
                    'generation_id'         => $cur->generation_id,
                ])->exists();

                // Has Scores?
                $cur->has_scores = \App\Models\Educational\Score\Score::whereIn('student_enrollment_id', $enrollments->pluck('id'))
                    ->where('semester_id', $cur->semester_id)
                    ->exists();
            }
        }

        $groupedData = null;

        if ($reportType === 'major') {
            $groupedData = $curriculums->groupBy(function($c) {
                return $c->majorDegreeLevel->major->name ?? 'Other';
            });
        } elseif ($reportType === 'year') {
            $groupedData = $curriculums->groupBy(function($c) {
                return $c->academicYear->name ?? 'Other';
            });
        }

        return [
            'curriculums' => $curriculums,
            'groupedData' => $groupedData,
            'reportType'  => $reportType,
            'filters'     => $request->all(),
            'major'       => Major::find($request->major_id),
            'academicYear'=> AcademicYear::find($request->academic_year_id),
            'exportedBy'  => auth()->user()->name ?? auth()->user()->email,
            'date'        => now()->format('d/m/Y'),
        ];
    }

    public function getJson(Request $request)
    {
        
        $query = Curriculum::with([
            'majorDegreeLevel', 
            'majorDegreeLevel.degreeLevel:id,name', 
            'majorDegreeLevel.major:id,name', 
            'academicYear:id,name,generations', 
            'semester:id,name', 
            'generation:id,generations as name',
            'studyShift:id,name',
            
        ])
        ->has('majorDegreeLevel')
        ->has('academicYear')
        ->has('semester')
        ->has('generation')
        ->has('studyShift')
        
        ->where('is_active', true)->orderBy('year_level', 'asc')->orderBy('semester_id', 'asc')->orderBy('shift_id', 'asc')->orderBy('generation_id', 'asc')->orderBy('academic_year_id', 'asc');

        if ($request->major_id) {
            $query->whereHas('majorDegreeLevel', fn($q) => $q->where('major_id', $request->major_id));
        }

        return response()->json([
            'curriculums' => $query->latest()->get(),
            'shifts' => StudyShift::all(),
        ]);
    }
}
