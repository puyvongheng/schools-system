<?php

namespace App\Http\Controllers\Educational\Calendar;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Educational\AcademicYear;
use App\Models\Educational\EducationLevel;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Builder;

class AcademicYearController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        // 1. Get Dropdown Data
        $educationLevels = EducationLevel::where('school_id', $schoolId)
            ->select('id', 'name')
            ->get();

        // 2. Build Query
        $query = AcademicYear::query()
            ->with('educationLevel:id,name')
            ->where('school_id', $schoolId);

        // 3. Search
        if ($request->input('search')) {
            $search = $request->input('search');
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        // 4. Pagination
        $academicYears = $query->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Educational/academicyears/Index', [
            'academicYears' => $academicYears,
            'educationLevels' => $educationLevels,
            'filters' => $request->only(['search']),
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->teacher?->school_id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'education_level_id' => 'required|exists:education_levels,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'generations' => 'required|string|max:50', // ✅ បន្ថែមថ្មី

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
            'generations' => 'required|string|max:50', // ✅ បន្ថែមថ្មី

            'education_level_id' => 'required|exists:education_levels,id',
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
