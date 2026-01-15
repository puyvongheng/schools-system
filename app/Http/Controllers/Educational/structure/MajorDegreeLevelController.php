<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use App\Models\Educational\{MajorDegreeLevel, DegreeLevel, Major};
use Illuminate\Http\Request;
use Inertia\Inertia;




class MajorDegreeLevelController extends Controller
{
    /**
     * Display a listing of all Major + Degree Level combinations.
     */

    public function index(Request $request)
    {
        $query = MajorDegreeLevel::with(['major', 'degreeLevel']);

        // 🔍 Filters
        if ($request->filled('major_id')) {
            $query->where('major_id', $request->major_id);
        }

        if ($request->filled('degree_level_id')) {
            $query->where('degree_level_id', $request->degree_level_id);
        }

        // 🔃 Sorting
        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = [
                'major_id',
                'degree_level_id',
                'created_at',
            ];

            $field = in_array($request->sort_field, $allowedSorts)
                ? $request->sort_field
                : 'created_at';

            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';

            $query->orderBy($field, $order);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        // 📄 Pagination
        $data = $query
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Educational/Major/MajorDegreeLevel', [
            'data' => $data,
            'majors' => Major::select('id', 'name')->get(),
            'degreeLevels' => DegreeLevel::select('id', 'name')->get(),
            'filters' => $request->only([
                'major_id',
                'degree_level_id',
                'sort_field',
                'sort_order',
            ]),
        ]);
    }


    /**
     * Store a new MajorDegreeLevel.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'major_id' => 'required|exists:majors,id',
            'degree_level_id' => 'required|exists:degree_levels,id',
        ]);


        // ✅ ពិនិត្យថាមាន data នេះរួចហើយឬអត់
        $exists = MajorDegreeLevel::where('major_id', $validated['major_id'])
            ->where('degree_level_id', $validated['degree_level_id'])
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'This Major-Degree Level already exists.',
            ], 409); // 409 = Conflict
        }



        $mdl = MajorDegreeLevel::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Major-Degree Level created successfully.',
            'data' => $mdl->load(['major', 'degreeLevel'])
        ], 201);
    }

    /**
     * Update a specific MajorDegreeLevel.
     */
    public function update(Request $request, $id)
    {
        $mdl = MajorDegreeLevel::findOrFail($id);

        $validated = $request->validate([
            'major_id' => 'required|exists:majors,id',
            'degree_level_id' => 'required|exists:degree_levels,id',
        ]);

        $mdl->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Major-Degree Level updated successfully.',
            'data' => $mdl->load(['major', 'degreeLevel'])
        ], 200);
    }

    /**
     * Delete a MajorDegreeLevel.
     */
    public function destroy($id)
    {
        $mdl = MajorDegreeLevel::findOrFail($id);
        $mdl->delete();

        return response()->json([
            'success' => true,
            'message' => 'Major-Degree Level deleted successfully.'
        ], 200);
    }
}
