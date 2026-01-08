<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Educational\Major;
use App\Models\Educational\Department;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class MajorController extends Controller
{
    // List all majors
    public function index()
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;
        $majors = collect();
        $departments = collect();

        if ($schoolId) {
            // Get majors whose department's faculty belongs to the school
            $majors = Major::with(['department.faculty'])
                ->whereHas('department.faculty', function ($query) use ($schoolId) {
                    $query->where('school_id', $schoolId);
                })
                ->get();

            // Get departments of this school for dropdown
            $departments = Department::whereHas('faculty', function ($query) use ($schoolId) {
                $query->where('school_id', $schoolId);
            })->get();
        }

        return Inertia::render('Educational/Major/Index', [
            'majors' => $majors,
            'departments' => $departments,
        ]);
    }


    public function index_json(Request $request)
    {
        try {
            $user = Auth::user();
            $schoolId = $user->teacher?->school_id;

            $query = Major::with(['department.faculty']);

            if ($schoolId) {
                $query->whereHas('department.faculty', function ($q) use ($schoolId) {
                    $q->where('school_id', $schoolId);
                });
            }

            // Optional filters
            if ($request->has('department_id') && $request->department_id) {
                $query->where('department_id', $request->department_id);
            }

            $majors = $query->get();

            return response()->json([
                'success' => true,
                'message' => 'Majors retrieved successfully.',
                'data' => $majors
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load majors: ' . $e->getMessage()
            ], 500);
        }
    }

    // Show create form
    public function create()
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        $departments = collect();
        if ($schoolId) {
            $departments = Department::whereHas('faculty', function ($query) use ($schoolId) {
                $query->where('school_id', $schoolId);
            })->get();
        }

        return Inertia::render('Educational/Major/Create', [
            'departments' => $departments
        ]);
    }

    // Store new major
    public function store(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        $request->validate([
            'name' => 'required|string|max:255',
            'department_id' => 'required|exists:departments,id',
        ]);

        // Check department belongs to teacher's school
        if ($schoolId) {
            $department = Department::where('id', $request->department_id)
                ->whereHas('faculty', function ($query) use ($schoolId) {
                    $query->where('school_id', $schoolId);
                })->first();

            if (!$department) {
                return redirect()->back()->withErrors([
                    'department_id' => 'Selected department does not belong to your school.'
                ]);
            }
        }

        Major::create($request->all());

        return redirect()->route('majors.index')
            ->with('success', 'Major created successfully.');
    }

    // Show edit form
    public function edit(Major $major)
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        $departments = collect();
        if ($schoolId) {
            $departments = Department::whereHas('faculty', function ($query) use ($schoolId) {
                $query->where('school_id', $schoolId);
            })->get();
        }

        return Inertia::render('Educational/Major/Edit', [
            'major' => $major,
            'departments' => $departments
        ]);
    }

    // Update major
    public function update(Request $request, Major $major)
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        $request->validate([
            'name' => 'required|string|max:255',
            'department_id' => 'required|exists:departments,id',
        ]);

        // Check department belongs to teacher's school
        if ($schoolId) {
            $department = Department::where('id', $request->department_id)
                ->whereHas('faculty', function ($query) use ($schoolId) {
                    $query->where('school_id', $schoolId);
                })->first();

            if (!$department) {
                return redirect()->back()->withErrors([
                    'department_id' => 'Selected department does not belong to your school.'
                ]);
            }
        }

        $major->update($request->all());

        return redirect()->route('majors.index')
            ->with('success', 'Major updated successfully.');
    }

    // Delete major
    public function destroy(Major $major)
    {
        $major->delete();
        return redirect()->route('majors.index')
            ->with('success', 'Major deleted successfully.');
    }
}
