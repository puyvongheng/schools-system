<?php

namespace App\Http\Controllers\Educational\Score\ScoreType;

use App\Http\Controllers\Controller;
use App\Models\Educational\Score\ScoreType;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ScoreTypeController extends Controller
{
    public function index()
    {
        $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'score_type')
            ->with('causer')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'description' => $a->description,
                'event' => $a->event,
                // 👇 user info (causer)
                'causer_id' => $a->causer_id,
                'causer_type' => class_basename($a->causer_type),
                'causer_name' => $a->causer ? ($a->causer->userInformation?->full_name ?? $a->causer->name) : 'System',
                'causer_avatar' => $a->causer?->userInformation?->avatar,

                'subject_id' => $a->subject_id,
                'properties' => $a->properties,
                'created_at' => $a->created_at?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Educational/Score/ScoreType/Index', [
            'score_types' => ScoreType::get(),
            'activities' => $activities,
        ]);
    }

    public function pdf(Request $request)
    {
        $scoreTypes = ScoreType::all();

        $html = view('Educational.pdf.score.score_types', [
            'scoreTypes' => $scoreTypes,
            'exportedBy' => auth()->user()->email ?? 'System',
            'date' => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-P',
        ]);

        $mpdf->SetTitle('របាយការណ៍ការកំណត់ប្រភេទពិន្ទុ');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('score_types.pdf', 'I');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'max_score' => [
                'required',
                'numeric',
                function ($attribute, $value, $fail) {
                    $currentTotal = ScoreType::sum('max_score');
                    if (round($currentTotal + $value, 2) > 100) {
                        $fail(__('validation.total_max_score_exceeded', ['total' => $currentTotal]));
                    }
                },
            ],
            'min_score' => 'required|numeric|min:0|lte:max_score',
        ]);

        ScoreType::create($request->all());

        return back()->with('success', 'Score type created');
    }

    public function update(Request $request, $id)
    {
        $scoreType = ScoreType::findOrFail($id);

        $request->validate([
            'name' => 'required|string',
            'max_score' => [
                'required',
                'numeric',
                function ($attribute, $value, $fail) use ($scoreType) {
                    $currentTotal = ScoreType::where('id', '!=', $scoreType->id)->sum('max_score');
                    // Use round to avoid floating point issues
                    if (round($currentTotal + $value, 2) > 100) {
                        $fail(__('validation.total_max_score_exceeded', ['total' => $currentTotal]));
                    }
                },
            ],
            'min_score' => 'required|numeric|min:0|lte:max_score',
        ]);

        $scoreType->update($request->all());

        return back()->with('success', 'Score type updated');
    }

    public function destroy(ScoreType $scoreType)
    {
        $scoreType->delete();

        return back()->with('success', 'Score type deleted');
    }
}
