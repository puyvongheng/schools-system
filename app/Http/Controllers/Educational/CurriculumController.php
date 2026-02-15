<?php

namespace App\Http\Controllers\Educational;

use App\Http\Controllers\Controller;
use App\Models\Educational\Curriculum;
use App\Models\Educational\CurriculumSubject;
use App\Models\Educational\Major;
use App\Models\Educational\Subject;
use App\Models\Educational\MajorDegreeLevel;
use App\Models\Educational\AcademicYear;
use App\Models\Educational\StudyShift;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

class CurriculumController extends Controller
{
    public function index(Request $request)
    {
        $majors = Major::with(['department'])->get();
        $academicYears = AcademicYear::latest()->get();
        $studyShifts = StudyShift::all();
        $majorDegreeLevels = MajorDegreeLevel::with(['major', 'degreeLevel'])->get();

        $selectedMajorId = $request->major_id ?? $majors->first()?->id;

        $query = Curriculum::with(['subjects', 'majorDegreeLevel', 'academicYear', 'studyShift']);

        // Filters
        if ($selectedMajorId) {
            $query->whereHas('majorDegreeLevel', function ($q) use ($selectedMajorId) {
                $q->where('major_id', $selectedMajorId);
            });
        }

        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        if ($request->year_level) {
            $query->where('year_level', $request->year_level);
        }

        if ($request->semester) {
            $query->where('semester', $request->semester);
        }

        if ($request->shift_id) {
            $query->where('shift_id', $request->shift_id);
        }

        if ($request->major_degree_level_id) {
            $query->where('major_degree_level_id', $request->major_degree_level_id);
        }

        $curriculums = $query->latest()->get();

        return Inertia::render('Educational/Curriculum/Index', [
            'majors' => $majors,
            'academicYears' => $academicYears,
            'studyShifts' => $studyShifts,
            'majorDegreeLevels' => $majorDegreeLevels,
            'selectedMajorId' => $selectedMajorId ? (int)$selectedMajorId : null,
            'curriculums' => $curriculums,
            'subjects' => Subject::all(),
            'filters' => $request->only(['major_id', 'academic_year_id', 'year_level', 'semester', 'shift_id', 'major_degree_level_id']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'major_id' => 'required|exists:majors,id',
            'major_degree_level_id' => 'nullable|exists:major_degree_levels,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'shift_id' => 'nullable|exists:study_shifts,id',
            'year_level' => 'required|integer|min:1|max:4',
            'semester' => 'required|integer|min:1|max:3',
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

        Curriculum::create([
            'major_degree_level_id' => $mdl_id,
            'academic_year_id' => $request->academic_year_id,
            'shift_id' => $request->shift_id,
            'year_level' => $request->year_level,
            'semester' => $request->semester,
            'name' => $request->name ?? "Year {$request->year_level} Semester {$request->semester}",
        ]);

        return back()->with('success', 'Curriculum created successfully.');
    }

    public function update(Request $request, Curriculum $curriculum)
    {
        $validated = $request->validate([
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'shift_id' => 'nullable|exists:study_shifts,id',
            'year_level' => 'required|integer|min:1|max:4',
            'semester' => 'required|integer|min:1|max:3',
            'name' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        $curriculum->update($validated);

        return back()->with('success', 'Curriculum updated successfully.');
    }

    public function destroy(Curriculum $curriculum)
    {
        $curriculum->delete();
        return back()->with('success', 'Curriculum deleted successfully.');
    }

    public function addSubject(Request $request, Curriculum $curriculum)
    {
        $validated = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'is_required' => 'boolean',
            'order' => 'nullable|integer',
        ]);

        $curriculum->subjects()->attach($request->subject_id, [
            'is_required' => $request->is_required ?? true,
            'order' => $request->order ?? 0,
        ]);

        return back()->with('success', 'Subject added to curriculum.');
    }

    public function removeSubject(Request $request, Curriculum $curriculum, $subjectId)
    {
        $curriculum->subjects()->detach($subjectId);
        return back()->with('success', 'Subject removed from curriculum.');
    }
}
