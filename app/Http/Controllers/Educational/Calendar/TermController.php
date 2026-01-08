<?php

namespace App\Http\Controllers\Educational\Calendar;

use App\Http\Controllers\Controller;
use App\Models\Educational\Term;
use App\Models\Educational\Semester;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;

class TermController extends Controller
{
    public function index(Request $request)
    {
        // 1. Define the Query
        $query = Term::query()
            ->with(['semester:id,name']) // Optimization: Only load id and name of semester
            ->select('id', 'name', 'semester_id', 'start_date', 'end_date'); // Optimization: Only load needed term columns

        // 2. Server-Side Search (Best for speed)
        if ($request->input('search')) {
            $search = $request->input('search');
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('semester', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // 3. Pagination (Load 10 items per page)
        // using withQueryString() keeps the search param when clicking "Next Page"
        $terms = $query->latest()
            ->paginate(10)
            ->withQueryString();

        // 4. Load Semesters for Dropdown (Optimized)
        // Only load ID and Name, sorted by latest
        $semesters = Semester::select('id', 'name')->latest()->get();

        return Inertia::render('Educational/Term/Index', [
            'terms' => $terms,       // Now returns a Paginator Object, not just an array
            'semesters' => $semesters,
            'filters' => $request->only(['search']), // Pass search back to view to keep input filled
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'semester_id' => 'required|exists:semesters,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        Term::create($validated);

        return redirect()->back()->with('success', 'Term created successfully.');
    }

    public function update(Request $request, Term $term)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'semester_id' => 'required|exists:semesters,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $term->update($validated);

        return redirect()->back()->with('success', 'Term updated successfully.');
    }

    public function destroy(Term $term)
    {
        $term->delete();
        return redirect()->back()->with('success', 'Term deleted successfully.');
    }
}
