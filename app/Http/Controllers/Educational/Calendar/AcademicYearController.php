<?php

namespace App\Http\Controllers\Educational\Calendar;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Educational\AcademicYear;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Builder;

class AcademicYearController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;


        // 2. Build Query
        $query = AcademicYear::query()
            ->where('school_id', $schoolId);
        // 3. Search
        if ($request->input('search')) {
            $search = $request->input('search');
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }


        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['name', 'generations', 'start_date', 'end_date', 'created_at'];

            $field = in_array($request->sort_field, $allowedSorts)
                ? $request->sort_field
                : 'created_at';

            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';

            $query->orderBy($field, $order);
        } else {
            // Default sorting
            $query->orderBy('created_at', 'desc');
        }


        // 4. Pagination
        $academicYears = $query->latest()
            ->paginate(10)
            ->withQueryString();


        return Inertia::render('Educational/academicyears/Index', [
            'academicYears' => $academicYears,
            'filters' => $request->only(['search', 'sort_field', 'sort_order']),
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'generations' => 'required|integer|min:1',

        ]);

        $validated['school_id'] = $schoolId;

        AcademicYear::create($validated);

        return redirect()->back()->with('success', 'Academic Year created successfully.');
    }

    public function update(Request $request, $id)
    {
        $academicYear = AcademicYear::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'generations' => 'required|integer|min:1',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $academicYear->update($validated);

        return redirect()->back()->with('success', 'Academic Year updated successfully.');
    }

    public function destroy($id)
    {
        $academicYear = AcademicYear::findOrFail($id);
        $academicYear->delete();

        return redirect()->back()->with('success', 'Academic Year deleted successfully.');
    }
}
