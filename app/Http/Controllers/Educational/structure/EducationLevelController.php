<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Educational\EducationLevel;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class EducationLevelController extends Controller
{
    // List all education levels for the logged-in teacher's school
    public function index()
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        $educationLevels = $schoolId
            ? EducationLevel::where('school_id', $schoolId)->get()
            : collect(); // empty if no school

        return Inertia::render('Educational/EducationLevel/Index', [
            'educationLevels' => $educationLevels
        ]);
    }


    // Store new education level
    public function store(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'description' => 'nullable|string',
        ]);

        // Automatically assign the school_id
        $validated['school_id'] = $schoolId;

        $level = EducationLevel::create($validated);

        return response()->json([
            'message' => 'Education Level created successfully',
            'educationLevel' => $level
        ], 201);
    }

    // Show edit form
    public function edit($id)
    {
        $level = EducationLevel::findOrFail($id);

        return Inertia::render('Educational/EducationLevel/Edit', [
            'educationLevel' => $level
        ]);
    }

    // Update education level
    public function update(Request $request, $id)
    {
        $level = EducationLevel::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'code' => 'nullable|string|max:50',
            'description' => 'nullable|string',
        ]);

        // Optionally keep school_id unchanged or allow update
        $level->update($validated);

        return response()->json([
            'message' => 'Education Level updated successfully',
            'educationLevel' => $level
        ], 200);
    }

    // Delete education level
    public function destroy($id)
    {
        $level = EducationLevel::findOrFail($id);
        $level->delete();

        return response()->json([
            'message' => 'Education Level deleted successfully',
        ], 200);
    }
}
