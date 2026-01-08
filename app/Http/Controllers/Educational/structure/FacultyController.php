<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Educational\Faculty;
use App\Models\Educational\EducationLevel;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;


class FacultyController extends Controller
{
    // List faculties
    public function index()
    {


        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;
        if (!$schoolId) {
            // No school assigned, return empty collection
            $faculties = collect();
            $educationLevels = collect();
        } else {
            // Only faculties belonging to this school
            $faculties = Faculty::with('departments')
                ->where('school_id', $schoolId)
                ->get();
            $educationLevels = EducationLevel::where('school_id', $schoolId)->get();
        }
        // $faculties = Faculty::with('departments')->get();
        // $educationLevels = EducationLevel::all(); // make sure this exists

        return Inertia::render('Educational/Faculty/Index', [
            'faculties' => $faculties,
            'educationLevels' => $educationLevels,

        ]);
    }

    // Show create form
    public function create()
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        $educationLevels = collect();
        if ($schoolId) {
            // បង្ហាញតែ education levels សម្រាប់ school នេះ
            $educationLevels = EducationLevel::where('school_id', $schoolId)->get();
        }
        return Inertia::render('Educational/Faculty/Create', [
            'educationLevels' => $educationLevels
        ]);
    }
    // Store new faculty
    public function store(Request $request)
    {

        $user = Auth::user();
        $schoolId = $user->teacher?->school_id; // get teacher's school


        $request->validate([
            'name' => 'required|string|max:255',
            'education_level_id' => 'required|exists:education_levels,id',
        ]);

        // Add school_id automatically
        $data = $request->all();
        $data['school_id'] = $schoolId;


        Faculty::create($data);

        return redirect()->route('faculties.index')
            ->with('success', 'Faculty created successfully.');
    }

    // Show edit form
    public function edit(Faculty $faculty)
    {
        $educationLevels = EducationLevel::all();
        return Inertia::render('Educational/Faculty/Edit', [
            'faculty' => $faculty,
            'educationLevels' => $educationLevels
        ]);
    }

    // Update faculty
    public function update(Request $request, Faculty $faculty)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'education_level_id' => 'required|exists:education_levels,id',
        ]);

        $faculty->update($request->all());

        return redirect()->route('faculties.index')
            ->with('success', 'Faculty updated successfully.');
    }

    // Delete faculty
    public function destroy(Faculty $faculty)
    {
        $faculty->delete();
        return redirect()->route('faculties.index')
            ->with('success', 'Faculty deleted successfully.');
    }



    // 🟢 Get faculties by school
    public function facultiesBySchool($schoolId)
    {
        // យក faculty ទាំងអស់នៅក្រោមសាលានោះ
        $faculties = Faculty::where('school_id', $schoolId)
            ->with('departments') // បើចង់យក departments ផង
            ->get(['id', 'name', 'education_level_id', 'school_id']);

        return response()->json($faculties);
    }


}
