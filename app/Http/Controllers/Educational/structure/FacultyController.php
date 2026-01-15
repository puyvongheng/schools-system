<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Educational\Faculty;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;


class FacultyController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        $query = Faculty::with('departments')
            ->where('school_id', $schoolId);

        // 🔃 Sorting
        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['id', 'name', 'created_at'];

            $field = in_array($request->sort_field, $allowedSorts)
                ? $request->sort_field
                : 'id';

            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';

            $query->orderBy($field, $order);
        } else {
            $query->orderBy('id', 'desc');
        }

        // 📄 Pagination
        $faculties = $query
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Educational/Faculty/Index', [
            'faculties' => $faculties,
            'filters' => $request->only(['sort_field', 'sort_order']),
        ]);
    }



    // Show create form
    public function create()
    {

        return Inertia::render('Educational/Faculty/Create', [
        ]);
    }
    // Store new faculty
    public function store(Request $request)
    {

        $user = Auth::user();
        $schoolId = $user->teacher?->school_id; // get teacher's school

        $request->validate([
            'name' => 'required|string|max:255',
        ]);
        $data = $request->all();
        $data['school_id'] = $schoolId;
        Faculty::create($data);
        return redirect()->route('faculties.index')
            ->with('success', 'Faculty created successfully.');
    }

    // Show edit form
    public function edit(Faculty $faculty)
    {
        return Inertia::render('Educational/Faculty/Edit', [
            'faculty' => $faculty,
        ]);
    }

    // Update faculty
    public function update(Request $request, Faculty $faculty)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $faculty->update($request->all());

        return redirect()->route('faculties.index')
            ->with('success', 'Faculty updated successfully.');
    }

    // Delete faculty
    public function destroy(Faculty $faculty)
    {
        $faculty->delete();
        return redirect()->route('faculties.index')
            ->with('success', 'Faculty deleted successfully.');
    }



    // 🟢 Get faculties by school
    public function facultiesBySchool($schoolId)
    {
        // យក faculty ទាំងអស់នៅក្រោមសាលានោះ
        $faculties = Faculty::where('school_id', $schoolId)
            ->with('departments') // បើចង់យក departments ផង
            ->get(['id', 'name', 'school_id']);

        return response()->json($faculties);
    }


}
