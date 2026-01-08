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
    public function index()
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;
        $departments = collect();
        $faculties = collect();
        if ($schoolId) {
            // Only departments belonging to faculties of this school
            $departments = Department::with('faculty')
                ->whereHas('faculty', function ($query) use ($schoolId) {
                    $query->where('school_id', $schoolId);
                })
                ->get();
            // Faculties of this school for dropdown
            $faculties = Faculty::where('school_id', $schoolId)->get();
        }



 return Inertia::render('Educational/Department/Index', [
            'departments' => $departments,
            'faculties'   => $faculties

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
