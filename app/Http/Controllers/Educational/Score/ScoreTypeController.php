<?php

namespace App\Http\Controllers\Educational\Score;

use App\Http\Controllers\Controller;
use App\Models\Educational\School;
use App\Models\Educational\Score\ScoreType;
use Illuminate\Http\Request;
use Inertia\Inertia;



class ScoreTypeController extends Controller
{
    public function index()
    {
        return Inertia::render('Educational/Score/ScoreType/Index', [
            'score_types' => ScoreType::with('school')->get(),
            'schools' => School::all(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'      => 'required|string',
            'max_score' => 'required|numeric',
            'weight'    => 'required|numeric',
            'school_id' => 'nullable|exists:schools,id',
        ]);

        ScoreType::create($data);

        return back()->with('success', 'Score type created');
    }

    public function update(Request $request, ScoreType $scoreType)
    {
        $data = $request->validate([
            'name'      => 'required|string',
            'max_score' => 'required|numeric',
            'weight'    => 'required|numeric',
            'school_id' => 'nullable|exists:schools,id',
        ]);

        $scoreType->update($data);

        return back()->with('success', 'Score type updated');
    }

    public function destroy(ScoreType $scoreType)
    {
        $scoreType->delete();

        return back()->with('success', 'Score type deleted');
    }
}
