<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Educational\Department;
use App\Models\Educational\Faculty;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;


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
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('departments')->where(function ($query) use ($request) {
                    return $query->where('faculty_id', $request->faculty_id);
                }),
            ],
            'faculty_id' => 'required|exists:faculties,id',
        ]);

        Department::create($validated);

        return redirect()->back()->with('success', 'Department created successfully.');
    }

    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('departments')->where(function ($query) use ($request) {
                    return $query->where('faculty_id', $request->faculty_id);
                })->ignore($department->id),
            ],
            'faculty_id' => 'required|exists:faculties,id',
        ]);

        $department->update($validated);

        return redirect()->back()->with('success', 'Department updated successfully!');
    }

    public function destroy(Department $department)
    {
        $department->delete();
        return redirect()->back()->with('success', 'Department deleted successfully.');
    }

    public function departmentsByFaculty($facultyId)
    {
        $departments = Department::where('faculty_id', $facultyId)->get(['id', 'name', 'faculty_id']);
        return response()->json($departments);
    }
}
