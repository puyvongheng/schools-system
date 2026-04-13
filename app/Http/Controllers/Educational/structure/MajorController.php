<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Educational\Structure\{Major, Department, Faculty};
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class MajorController extends Controller
{
    public function index(Request $request)
    {
        $departments = Department::get();
        $faculties = Faculty::get();
      
        $query = Major::with(['department.faculty'])->whereHas('department.faculty');

        if ($request->filled('faculty_id')) {
            $query->whereHas('department', function($q) use ($request) {
                $q->where('faculty_id', $request->faculty_id);
            });
        }

        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('code', 'like', '%' . $request->search . '%');
            });
        }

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

        // Load recent activity logs
        $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'major')
            ->with('causer')
            ->latest()
            ->take(20)
            ->get()
            ->map(fn($a) => [
                'id'          => $a->id,
                'description' => $a->description,
                'event'       => $a->event,
                'causer_name' => $a->causer?->name ?? $a->causer?->email ?? 'System',
                'subject_id'  => $a->subject_id,
                'properties'  => $a->properties,
                'created_at'  => $a->created_at?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Educational/Structure/Major/Index', [
            'majors'      => $majors,
            'departments' => $departments,
            'faculties'   => $faculties,
            'filters'     => $request->only([
                'faculty_id',
                'department_id',
                'search',
                'sort_field',
                'sort_order',
            ]),
            'activities'  => $activities,
        ]);
    }


    // public function index_json(Request $request)
    // {
    //     try {

    //         $query = Major::with(['department.faculty']);
    //         if ($request->has('department_id') && $request->department_id) {
    //             $query->where('department_id', $request->department_id);
    //         }
    //         $majors = $query->get();
    //         return response()->json([
    //             'success' => true,
    //             'message' => 'Majors retrieved successfully.',
    //             'data' => $majors
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Failed to load majors: ' . $e->getMessage()
    //         ], 500);
    //     }
    // }
    // public function create()
    // {
    //     $departments = Department::get();
    //     return Inertia::render('Educational/Structure/Major/Create', [
    //         'departments' => $departments
    //     ]);
    // }

    // Store new major
    public function store(Request $request)
    {
        $request->validate([
     'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('majors')->where(function ($query) use ($request) {
                    return $query->where('department_id', $request->department_id);
                }),
            ],
                        'department_id' => 'required|exists:departments,id',
        ]);
        Major::create($request->all());
        return redirect()->route('majors.index')->with('success', 'Major created successfully.');
    }

    // Show edit form
    // public function edit(Major $major)
    // {
    //     $departments = Department::get();
    //     return Inertia::render('Educational/Structure/Major/Edit', [
    //         'major' => $major,
    //         'departments' => $departments
    //     ]);
    // }

    // Update major
    public function update(Request $request, Major $major)
    {

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('majors')->ignore($major->id)->where(function ($query) use ($request) {
                    return $query->where('department_id', $request->department_id);
                }),
            ],
            'department_id' => 'required|exists:departments,id',
        ]);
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
