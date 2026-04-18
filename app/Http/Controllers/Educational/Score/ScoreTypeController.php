<?php
namespace App\Http\Controllers\Educational\Score;
use App\Http\Controllers\Controller;
use App\Models\Educational\Score\ScoreType;
use Illuminate\Http\Request;
use Inertia\Inertia;
class ScoreTypeController extends Controller
{
    public function index()
    {
        $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'score_type')
            ->with('causer')
            ->latest()
            ->take(20)
            ->get()
            ->map(fn($a) => [
                'id'          => $a->id,
                'description' => $a->description,
                'event'       => $a->event,
                'causer_name' => $a->causer?->name ?? $a->causer?->email ?? 'System',
                'subject_id'  => $a->subject_id,
                'properties'  => $a->properties,
                'created_at'  => $a->created_at?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Educational/Score/ScoreType/Index', [
            'score_types' => ScoreType::get(),
            'activities'  => $activities,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'      => 'required|string',
            'max_score' => 'required|numeric',
            'min_score' => 'required|numeric',
        ]);
        ScoreType::create($data);
        return back()->with('success', 'Score type created');
    }
    public function update(Request $request, ScoreType $scoreType)
    {
        $data = $request->validate([
            'name'      => 'required|string',
            'max_score' => 'required|numeric',
            'min_score' => 'required|numeric',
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
