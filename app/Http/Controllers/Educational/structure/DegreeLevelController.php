<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Educational\DegreeLevel;

class DegreeLevelController extends Controller
{
    /**
     * 🟢 Get all degree levels
     */
    public function index()
    {
        try {
            $levels = DegreeLevel::orderBy('id', 'asc')->get();

            return response()->json([
                'success' => true,
                'message' => 'Degree Levels retrieved successfully.',
                'data' => $levels,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load degree levels: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 🟢 Store a new degree level
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:degree_levels,name',
                'description' => 'nullable|string|max:500',
                'duration_years' => 'nullable|integer|min:1|max:10',
            ]);

            $level = DegreeLevel::create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Degree Level created successfully.',
                'data' => $level,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create degree level: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 🟡 Update an existing degree level
     */
    public function update(Request $request, $id)
    {
        try {
            $level = DegreeLevel::findOrFail($id);

            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:degree_levels,name,' . $id,
                'description' => 'nullable|string|max:500',
                'duration_years' => 'nullable|integer|min:1|max:10',
            ]);

            $level->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Degree Level updated successfully.',
                'data' => $level,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update degree level: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 🔴 Delete a degree level
     */
    public function destroy($id)
    {
        try {
            $level = DegreeLevel::findOrFail($id);
            $level->delete();

            return response()->json([
                'success' => true,
                'message' => 'Degree Level deleted successfully.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete degree level: ' . $e->getMessage(),
            ], 500);
        }
    }
}
