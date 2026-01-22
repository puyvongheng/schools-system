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
    public function index(Request $request)
    {
        $departments = Department::whereHas('faculty');
        $query = Major::with(['department.faculty'])
            ->whereHas('department.faculty');

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        // 🔃 Sorting
        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['name', 'duration_years', 'created_at'];
            $field = in_array($request->sort_field, $allowedSorts)? $request->sort_field: 'created_at';
            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';

            $query->orderBy($field, $order);
        } else {
            $query->orderBy('created_at', 'desc');
        }
        $majors = $query->paginate(10)->withQueryString();

        return Inertia::render('Educational/Major/Index', [
            'majors'      => $majors,
            'departments' => $departments,
            'filters'    => $request->only([
                'department_id',
                'sort_field',
                'sort_order',
            ]),
        ]);
    }


    public function index_json(Request $request)
    {
        try {

            $query = Major::with(['department.faculty']);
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
    public function create()
    {
        $departments = Department::get();
        return Inertia::render('Educational/Major/Create', [
            'departments' => $departments
        ]);
    }

    // Store new major
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'department_id' => 'required|exists:departments,id',
        ]);
        Major::create($request->all());
        return redirect()->route('majors.index')->with('success', 'Major created successfully.');
    }

    // Show edit form
    public function edit(Major $major)
    {
        $departments = Department::get();
        return Inertia::render('Educational/Major/Edit', [
            'major' => $major,
            'departments' => $departments
        ]);
    }

    // Update major
    public function update(Request $request, Major $major)
    {

        $request->validate([
            'name' => 'required|string|max:255',
            'department_id' => 'required|exists:departments,id',
        ]);
        // Check department belongs to teacher's school
        // $department = Department::where('id', $request->department_id)->whereHas('faculty')->first();
        $major->update($request->all());
        return redirect()->route('majors.index')->with('success', 'Major updated successfully.');
    }

    // Delete major
    public function destroy(Major $major)
    {
        $major->delete();
        return redirect()->route('majors.index')->with('success', 'Major deleted successfully.');
    }
}
