<?php

namespace App\Http\Controllers\Educational\Score;

use App\Http\Controllers\Controller;
use App\Models\Educational\Score\ScoreFormula;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ScoreFormulaController extends Controller
{
    public function index()
    {
        return Inertia::render('Educational/Score/Formula/Index', [
            'formulas' => ScoreFormula::latest()->get()
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'formula' => 'required|string',
            'description' => 'nullable|string',
        ]);

        ScoreFormula::create($data);

        return redirect()->back()->with('success', 'Formula created successfully.');
    }

    public function update(Request $request, ScoreFormula $formula)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'formula' => 'required|string',
            'description' => 'nullable|string',
        ]);

        $formula->update($data);

        return redirect()->back()->with('success', 'Formula updated successfully.');
    }

    public function destroy(ScoreFormula $formula)
    {
        $formula->delete();
        return redirect()->back()->with('success', 'Formula deleted successfully.');
    }
}
