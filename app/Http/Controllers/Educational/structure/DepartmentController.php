<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Educational\Department;
use App\Models\Educational\Faculty;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;


class DepartmentController extends Controller
{
    // List all departments

    public function index(Request $request)
    {

        $faculties = Faculty::get();
        $query = Department::with('faculty')->whereHas('faculty');

        if ($request->filled('faculty_id')) {
            $query->where('faculty_id', $request->faculty_id);
        }

        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['name', 'created_at'];

            $field = in_array($request->sort_field, $allowedSorts) ? $request->sort_field : 'created_at';

            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';

            $query->orderBy($field, $order);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        // 📄 Pagination
        $departments = $query->paginate(10)->withQueryString();

        return Inertia::render('Educational/Department/Index', [
            'departments' => $departments,
            'faculties'   => $faculties,
            'filters'     => $request->only([
                'faculty_id',
                'sort_field',
                'sort_order',
            ]),
        ]);
    }



    // Store new department
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'faculty_id' => 'required|exists:faculties,id',
        ]);
        try {
            $department = Department::create($validated);
            $department->load('faculty');
            return response()->json([
                'success' => true,
                'message' => 'Department created successfully.',
                'data' => $department
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to create department.',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'faculty_id' => 'required|exists:faculties,id',
        ]);

        try {
            $department->update($validated);
            $department->load('faculty');
            return response()->json([
                'success' => true,
                'message' => 'Department updated successfully!',
                'data' => $department
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to update department.',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy(Department $department)
    {
        try {
            $department->delete();
            return response()->json([
                'success' => true,
                'message' => 'Department deleted successfully.',
                'id' => $department->id
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete department.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function departmentsByFaculty($facultyId)
    {
        $departments = Department::where('faculty_id', $facultyId)->get(['id', 'name', 'faculty_id']);
        return response()->json($departments);
    }
}
