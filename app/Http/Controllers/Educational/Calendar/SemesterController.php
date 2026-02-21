<?php

namespace App\Http\Controllers\Educational\Calendar;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Educational\Semester;
use App\Models\Educational\AcademicYear;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Builder;

class SemesterController extends Controller
{
    public function index(Request $request)
    {
        // 1. Load Dropdown Data (Optimized)
        $academicYears = AcademicYear::select('id', 'name')->latest()->get();

        // 2. Default to latest Academic Year if none selected and not searching
        $selectedYearId = $request->input('academic_year_id');
        if (!$selectedYearId && !$request->filled('search')) {
            $selectedYearId = $academicYears->first()?->id;
        }

        // 3. Build Query
        $query = Semester::query()->with(['academicYear:id,name'])->whereHas('academicYear');

        // 4. Filters
        if ($request->input('search')) {
            $search = $request->input('search');
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('academicYear', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($selectedYearId) {
            $query->where('academic_year_id', $selectedYearId);
        }

        // 5. Sorting
        if ($request->filled('sort_field') && $request->filled('sort_order')) {
            $allowedSorts = ['id', 'name', 'academic_year_id', 'start_date', 'end_date', 'created_at'];
            $field = in_array($request->sort_field, $allowedSorts) ? $request->sort_field : 'created_at';
            $order = $request->sort_order === 'ascend' ? 'asc' : 'desc';
            $query->orderBy($field, $order);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        // 6. Pagination
        $semesters = $query->paginate(10)->withQueryString();

        return Inertia::render('Educational/Semester/Index', [
            'semesters' => $semesters,
            'academicYears' => $academicYears,
            'filters' => array_merge($request->only(['search', 'sort_field', 'sort_order']), [
                'academic_year_id' => $selectedYearId
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'academic_year_id' => 'required|exists:academic_years,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);
    
        // Check if a semester with the same name and academic_year_id already exists
        $existingSemester = Semester::where('name', $validated['name'])
                                    ->where('academic_year_id', $validated['academic_year_id'])
                                    ->first();

        if ($existingSemester) {
            return redirect()->back()->withInput()->withErrors(['name' => 'A semester with this name already exists for the selected academic year.']);
        }

        

        Semester::create($validated);
        return redirect()->back()->with('success', 'Semester created successfully.');
    }

    public function update(Request $request, Semester $semester)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'academic_year_id' => 'required|exists:academic_years,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);
        $semester->update($validated);
        return redirect()->back()->with('success', 'Semester updated successfully.');
    }

    public function destroy(Semester $semester)
    {
        $semester->delete();
        return redirect()->back()->with('success', 'Semester deleted successfully.');
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|boolean',
        ]);

        $semester = Semester::findOrFail($id);
        $semester->status = $request->status;
        $semester->save();

        return redirect()->back()->with('success', 'Semester status updated.');
    }
}
