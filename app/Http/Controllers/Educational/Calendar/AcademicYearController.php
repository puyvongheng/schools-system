<?php

namespace App\Http\Controllers\Educational\Calendar;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Educational\AcademicYear;
use Inertia\Inertia;
use Illuminate\Database\Eloquent\Builder;

class AcademicYearController extends Controller
{
    public function index(Request $request)
    {
        $query = AcademicYear::query();

        // Search
        if ($request->input('search')) {
            $search = $request->input('search');
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('generations', 'like', "%{$search}%");
            });
        }

        // Sorting
        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['name', 'generations', 'start_date', 'end_date', 'created_at', 'status'];

            $field = in_array($request->sort_field, $allowedSorts)
                ? $request->sort_field
                : 'created_at';

            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';

            $query->orderBy($field, $order);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $academicYears = $query
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Educational/academicyears/Index', [
            'academicYears' => $academicYears,
            'filters' => $request->only(['search', 'sort_field', 'sort_order']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'start_date'  => 'required|date',
            'end_date'    => 'required|date|after_or_equal:start_date',
            'generations' => 'required|integer|min:1',
        ]);


            // Check if an academic year with the same name already exists
        $existingAcademicYear = AcademicYear::where('name', $validated['name'])->first();

        if ($existingAcademicYear) {
            return redirect()->back()->withInput()->withErrors(['name' => 'An academic year with this name already exists.']);
        }


        // default status true
        $validated['status'] = true;

        AcademicYear::create($validated);

        return redirect()->back()->with('success', 'Academic Year created successfully.');
    }

    public function update(Request $request, $id)
    {
        $academicYear = AcademicYear::findOrFail($id);

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'generations' => 'required|integer|min:1',
            'start_date'  => 'required|date',
            'end_date'    => 'required|date|after_or_equal:start_date',
        ]);

                // Check for duplicate academic year names, excluding the current academic year being updated
        $existingAcademicYear = AcademicYear::where('name', $validated['name'])
                                            ->where('id', '!=', $academicYear->id) // Exclude the current academic year
                                            ->first();

        if ($existingAcademicYear) {
            return redirect()->back()->withInput()->withErrors(['name' => 'Another academic year with this name already exists.']);
        }





        $academicYear->update($validated);

        return redirect()->back()->with('success', 'Academic Year updated successfully.');
    }


    public function destroy($id)
    {
        // Using route model binding for consistency and cleaner code
        $academicYear = AcademicYear::findOrFail($id);

        // Optional: Add a check for related semesters before deleting
        if ($academicYear->semesters()->count() > 0) {
            return redirect()->back()->with('error', 'Cannot delete academic year because it has associated semesters.');
        }
        $academicYear->delete();
        return redirect()->back()->with('success', 'Academic Year deleted successfully.');
    }




    // ✅ STATUS UPDATE
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|boolean',
        ]);

        $academicYear = AcademicYear::findOrFail($id);
        $academicYear->status = $request->status;
        $academicYear->save();

        return redirect()->back()->with('success', 'Status updated successfully.');
    }
}
