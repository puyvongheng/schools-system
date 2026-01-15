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
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        // Faculties for filter dropdown
        $faculties = Faculty::where('school_id', $schoolId)->get();

        $query = Department::with('faculty')
            ->whereHas('faculty', function ($q) use ($schoolId) {
                $q->where('school_id', $schoolId);
            });

        // 🔍 Filter by faculty
        if ($request->filled('faculty_id')) {
            $query->where('faculty_id', $request->faculty_id);
        }

        // 🔃 Sorting
        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['name', 'created_at'];

            $field = in_array($request->sort_field, $allowedSorts)
                ? $request->sort_field
                : 'created_at';

            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';

            $query->orderBy($field, $order);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        // 📄 Pagination
        $departments = $query
            ->paginate(10)
            ->withQueryString();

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
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        // ✅ Validate input
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'faculty_id' => 'required|exists:faculties,id',
        ]);

        // ✅ Check faculty belongs to teacher's school
        if ($schoolId) {
            $faculty = Faculty::where('id', $validated['faculty_id'])
                ->where('school_id', $schoolId)
                ->first();

            if (!$faculty) {
                return response()->json([
                    'success' => false,
                    'error' => 'Selected faculty does not belong to your school.'
                ], 403);
            }
        }

        try {
            // ✅ Create new department
            $department = Department::create($validated);

            // ✅ Load faculty relation for frontend display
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





    // Update department
    public function update(Request $request, Department $department)
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        // ✅ Validate input
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'faculty_id' => 'required|exists:faculties,id',
        ]);

        // ✅ Verify faculty belongs to teacher's school
        if ($schoolId) {
            $faculty = Faculty::where('id', $validated['faculty_id'])
                ->where('school_id', $schoolId)
                ->first();

            if (!$faculty) {
                return response()->json([
                    'success' => false,
                    'error' => 'Selected faculty does not belong to your school.'
                ], 403);
            }
        }

        try {
            $department->update($validated);
            $department->load('faculty'); // include faculty relation for Vue table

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


    // Delete department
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


    // 🟢 Get departments by faculty
    public function departmentsByFaculty($facultyId)
    {
        // ទាញ departments ដែលស្ថិតក្នុង faculty នោះ
        $departments = Department::where('faculty_id', $facultyId)
            ->get(['id', 'name', 'faculty_id']);

        return response()->json($departments);
    }
}
