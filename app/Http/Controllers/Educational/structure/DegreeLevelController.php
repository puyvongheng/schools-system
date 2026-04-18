<?php

namespace App\Http\Controllers\Educational\Structure;

use App\Http\Controllers\Controller;
use App\Models\Educational\Structure\DegreeLevel;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;

class DegreeLevelController extends Controller
{
    /**
     * 🟢 Show degree levels page
     */
    public function index()
    {
        try {
            $levels = DegreeLevel::orderBy('id', 'asc')->get();
            return Inertia::render(
                'Educational/Structure/DegreeLevel/Index',
                [
                    'levels' => $levels,
                ]
            );
        } catch (\Exception $e) {
            Log::error("Error loading degree levels: " . $e->getMessage());
            return back()->with('error', 'មានបញ្ហាក្នុងការទាញយកទិន្នន័យ ❌');
        }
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

        try {
            $exists = DegreeLevel::where('name', $validated['name'])->exists();
            if ($exists) {
                return redirect()->back()->with('error', 'កម្រិតសិក្សានេះមានរួចហើយ ⚠️');
            }

            DegreeLevel::create($validated);
            return redirect()->route('degree-levels.index')->with('success', 'បានបង្កើតជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to store degree level: " . $e->getMessage(), ['request' => $request->all()]);
            return redirect()->route('degree-levels.index')->with('error', 'បរាជ័យក្នុងការបង្កើត ❌');
        }
    }

    /**
     * 🟡 Update an existing degree level
     */
    public function update(Request $request, $id)
    {
        try {
            $level = DegreeLevel::findOrFail($id);
            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:degree_levels,name,' . $id,
                'description' => 'nullable|string|max:500',
                'duration_years' => 'nullable|integer|min:1|max:10',
            ]);
            $exists = DegreeLevel::where('name', $validated['name'])
                ->where('id', '!=', $id)
                ->exists();
            if ($exists) {
                return redirect()->back()->with('error', 'ឈ្មោះកម្រិតសិក្សានេះមានរួចហើយ ⚠️');
            }

            $level->update($validated);
            return redirect()->back()->with('success', 'បានធ្វើបច្ចុប្បន្នភាពជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to update degree level: " . $e->getMessage(), ['id' => $id, 'request' => $request->all()]);
            return redirect()->back()->with('error', 'បរាជ័យក្នុងការធ្វើបច្ចុប្បន្នភាព ❌');
        }
    }

    /**
     * 🔴 Delete degree level
     */
    public function destroy($id)
    {
        try {
            $level = DegreeLevel::findOrFail($id);
            $level->delete();
            return redirect()->back()->with('success', 'បានលុបដោយជោគជ័យ ✅');
        } catch (\Exception $e) {
            Log::error("Failed to delete degree level: " . $e->getMessage(), ['id' => $id]);
            return redirect()->back()->with('error', 'បរាជ័យក្នុងការលុប ❌');
        }
    }
}
