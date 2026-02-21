<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use App\Models\Educational\{MajorDegreeLevel, DegreeLevel, Major, Department, Faculty};
use Illuminate\Http\Request;
use Inertia\Inertia;

class MajorDegreeLevelController extends Controller
{
   
    public function index(Request $request)
    {
        $query = MajorDegreeLevel::with(['major.department.faculty', 'degreeLevel']);

        if ($request->filled('faculty_id')) {
            $query->whereHas('major.department', function($q) use ($request) {
                $q->where('faculty_id', $request->faculty_id);
            });
        }

        if ($request->filled('department_id')) {
            $query->whereHas('major', function($q) use ($request) {
                $q->where('department_id', $request->department_id);
            });
        }

        if ($request->filled('major_id')) {
            $query->where('major_id', $request->major_id);
        }

        if ($request->filled('degree_level_id')) {
            $query->where('degree_level_id', $request->degree_level_id);
        }
        
        // ... sorting logic ...
        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['major_id', 'degree_level_id', 'created_at'];
            $field = in_array($request->sort_field, $allowedSorts)? $request->sort_field: 'created_at';
            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';
            $query->orderBy($field, $order);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        return Inertia::render('Educational/Major/MajorDegreeLevel', [
            'data'         => $query->paginate(10)->withQueryString(),
            'majors'       => Major::get(),
            'departments'  => Department::get(),
            'faculties'    => Faculty::get(),
            'degreeLevels' => DegreeLevel::get(),
            'filters'      => $request->only(['faculty_id', 'department_id', 'major_id', 'degree_level_id', 'sort_field', 'sort_order']),
        ]);
    }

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
