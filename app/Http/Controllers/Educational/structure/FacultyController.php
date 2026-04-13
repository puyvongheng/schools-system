<?php

namespace App\Http\Controllers\Educational\structure;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Educational\Structure\Faculty;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;


class FacultyController extends Controller
{
    public function index(Request $request)
    {
        $query = Faculty::with('departments');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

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

        // Load recent activity logs
        $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'faculty')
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

        return Inertia::render('Educational/Structure/Faculty/Index', [
            'faculties' => $faculties,
            'filters' => $request->only(['search', 'sort_field', 'sort_order']),
            'activities' => $activities,
        ]);
    }



    // Show create form
    public function create()
    {
        return Inertia::render('Educational/Structure/Faculty/Create', [ ]);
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
        return Inertia::render('Educational/Structure/Faculty/Edit', [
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
