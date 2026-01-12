<?php

namespace App\Http\Controllers\Educational\Structure;

use App\Http\Controllers\Controller;
use App\Models\Educational\DegreeLevel;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DegreeLevelController extends Controller
{
    /**
     * 🟢 Show degree levels page
     */
    public function index()
    {
        $levels = DegreeLevel::orderBy('id', 'asc')->get();

        return Inertia::render(
            'Educational/DegreeLevel/Index',
            [
                'levels' => $levels,
            ]
        );
    }

    /**
     * 🟢 Store a new degree level
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:degree_levels,name',
            'description' => 'nullable|string|max:500',
            'duration_years' => 'nullable|integer|min:1|max:10',
        ]);

        DegreeLevel::create($validated);

        return redirect()
            ->route('degree-levels.index')
            ->with('success', 'Degree Level created successfully.');
    }

    /**
     * 🟡 Update an existing degree level
     */
    public function update(Request $request, $id)
    {
        $level = DegreeLevel::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:degree_levels,name,' . $id,
            'description' => 'nullable|string|max:500',
            'duration_years' => 'nullable|integer|min:1|max:10',
        ]);

        $level->update($validated);

        return redirect()
            ->back()
            ->with('success', 'Degree Level updated successfully.');
    }

    /**
     * 🔴 Delete degree level
     */
    public function destroy($id)
    {
        $level = DegreeLevel::findOrFail($id);
        $level->delete();

        return redirect()
            ->back()
            ->with('success', 'Degree Level deleted successfully.');
    }
}
