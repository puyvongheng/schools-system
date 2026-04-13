<?php

namespace App\Http\Controllers\Educational;

use App\Http\Controllers\Controller;
use App\Models\Educational\Scholarship;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ScholarshipController extends Controller
{
    public function index(Request $request)
    {
        $scholarships = Scholarship::orderBy('created_at', 'desc')->get();
        return Inertia::render('Educational/Scholarship/Index', [
            'scholarships' => $scholarships
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'discount_percent' => 'required|numeric|min:0|max:100',
            'valid_semesters' => 'required|integer|min:1',
            'min_gpa_required' => 'nullable|numeric|min:0|max:4',
            'description' => 'nullable|string',
        ]);

        Scholarship::create($validated);
        return redirect()->back()->with('success', 'បានបន្ថែមប្រភេទអាហារូបករណ៍ជោគជ័យ ✅');
    }

    public function update(Request $request, Scholarship $scholarship)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'discount_percent' => 'required|numeric|min:0|max:100',
            'valid_semesters' => 'required|integer|min:1',
            'min_gpa_required' => 'nullable|numeric|min:0|max:4',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $scholarship->update($validated);
        return redirect()->back()->with('success', 'បានធ្វើបច្ចុប្បន្នភាពអាហារូបករណ៍ជោគជ័យ ✅');
    }

    public function destroy(Scholarship $scholarship)
    {
        $scholarship->delete();
        return redirect()->back()->with('success', 'បានលុបអាហារូបករណ៍ជោគជ័យ ✅');
    }
}
