<?php

namespace App\Http\Controllers\Educational;

use App\Http\Controllers\Controller;
use App\Models\Educational\Curriculum;
use App\Models\Educational\CurriculumSubject;
use App\Models\Educational\Major;
use App\Models\Educational\Subject;
use App\Models\Educational\MajorDegreeLevel;
use App\Models\Educational\AcademicYear;
use App\Models\Educational\Semester;
use App\Models\Educational\StudyShift;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class CurriculumController extends Controller
{
    public function index(Request $request)
    {



        $majors = Major::with(['department'])->get();
        $academicYears = AcademicYear::latest()->get(); // Assuming 'latest' means most recent year
     
        $studyShifts = StudyShift::select('id', 'name_kh as name')->get();
        $majorDegreeLevels = MajorDegreeLevel::with(['major', 'degreeLevel'])->get();

        // null = "show all" — do NOT auto-select the first major
        $selectedMajorId = $request->major_id ? (int)$request->major_id : null;

        $query = Curriculum::with([
            'subjects', 
            'majorDegreeLevel.major',
         'majorDegreeLevel.DegreeLevel',


             'academicYear', 
             'studyShift',
              'semester'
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
        ]);

        // Keep selected major_id as-is (null = show all)
        $filters['major_id'] = $selectedMajorId;
        // Reflect the academic year that was actually applied
        if (!isset($filters['academic_year_id']) && $academicYears->isNotEmpty()) {
            $filters['academic_year_id'] = $academicYears->last()->id;
        }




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
        ]);

        return back()->with('success', 'Curriculum created successfully.');
    }



    public function update(Request $request, Curriculum $curriculum)
    {
        $validated = $request->validate([
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'semester_id' => 'nullable|exists:semesters,id', // Corrected 'semester' to 'semesters'
            'shift_id' => 'nullable|exists:study_shifts,id',
            'year_level' => 'required|integer|min:1|max:4',
            'name' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        $curriculum->update($validated);

        return back()->with('success', 'Curriculum updated successfully.');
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
                ]);
                $created++;
            }
        });

        return back()->with('success', "Created {$created} curriculum(s). Skipped {$skipped} duplicate(s).");
    }


    /**
     * Return curriculums as JSON (used by /educational/curriculums/json route).
     */
    public function getJson(Request $request)
    {
        $query = Curriculum::with(['subjects', 'majorDegreeLevel', 'academicYear', 'semester']);
        if ($request->major_id) {
            $query->whereHas('majorDegreeLevel', fn($q) => $q->where('major_id', $request->major_id));
        }
        return response()->json($query->latest()->get());
    }
}
