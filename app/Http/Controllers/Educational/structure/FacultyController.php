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

        $query = Faculty::with('departments');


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
        $faculties = $query->paginate(10)->withQueryString();
        return Inertia::render('Educational/Faculty/Index', [
            'faculties' => $faculties,
            'filters' => $request->only(['sort_field', 'sort_order']),
        ]);
    }



    // Show create form
    public function create()
    {
        return Inertia::render('Educational/Faculty/Create', [ ]);
    }
    // Store new faculty
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:faculties,name', // Added unique rule
        ]);

        $data = $request->all();
        Faculty::create($data);
        return redirect()->route('faculties.index')->with('success', 'Faculty created successfully.');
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
            'name' => 'required|string|max:255|unique:faculties,name,' . $faculty->id,
        ]);
        $faculty->update($request->all());
        return redirect()->route('faculties.index')->with('success', 'Faculty updated successfully.');
    }

    // Delete faculty
    public function destroy(Faculty $faculty)
    {
        $faculty->delete();
        return redirect()->route('faculties.index')->with('success', 'Faculty deleted successfully.');
    }





}
