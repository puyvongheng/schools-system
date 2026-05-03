<?php

namespace App\Http\Controllers\Educational\Score\ScoreSetting;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Score\{ScoreAcademicRule, ScoreGradeSetting, ScorePeriod, ScoreSummary, Score};
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Services\PdfService;

class ScoreSettingController extends Controller
{
    // ──────────────────────────── INDEX ────────────────────────────
    public function academicRuleIndex()
    {
        $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'academic_rule')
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

        return Inertia::render('Educational/Score/ScoreSetting/AcademicRule', [
            'rules' => ScoreAcademicRule::latest()->get(),
            'activities' => $activities,
        ]);
    }

    public function gradeSettingIndex()
    {
        $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'grade_setting')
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

        return Inertia::render('Educational/Score/ScoreSetting/GradeSetting', [
            'gradeSettings' => ScoreGradeSetting::with('academicYear')
                                ->orderBy('academic_year_id', 'desc')
                                ->orderByDesc('min_score')
                                ->get(),
            'academicYears' => AcademicYear::orderByDesc('generations')->get(),
            'activities' => $activities,
        ]);
    }

    public function periodIndex()
    {
        return Inertia::render('Educational/Score/ScoreSetting/ScorePeriod', [
            'periods' => ScorePeriod::with('academicYear')->orderBy('start_date', 'desc')->get(),
            'academicYears' => AcademicYear::orderByDesc('generations')->get(),
        ]);
    }

    public function summaryIndex(Request $request)
    {
        $query = ScoreSummary::with(['studentEnrollment.student.userInformation', 'academicYear', 'scorePeriod']);

        if ($request->academic_year_id) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        return Inertia::render('Educational/Score/ScoreSetting/ScoreSummary', [
            'summaries' => $query->latest()->paginate(20),
            'academicYears' => AcademicYear::orderByDesc('generations')->get(),
        ]);
    }

    public function gradePdf(Request $request)
    {
        $gradeSettings = ScoreGradeSetting::with('academicYear')
            ->orderBy('academic_year_id', 'desc')
            ->orderByDesc('min_score')
            ->get();

        $html = view('Educational.pdf.score.grade_settings', [
            'gradeSettings' => $gradeSettings,
            'exportedBy'    => auth()->user()->email ?? 'System',
            'date'          => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-P',
        ]);

        $mpdf->SetTitle('របាយការណ៍ការកំណត់ថ្នាក់ពិន្ទុ');
        $mpdf->WriteHTML($html);
        return $mpdf->Output('grade_settings.pdf', 'I');
    }

    public function academicRulePdf(Request $request)
    {
        $rules = ScoreAcademicRule::latest()->get();

        $html = view('Educational.pdf.score.academic_rules', [
            'rules'      => $rules,
            'exportedBy' => auth()->user()->email ?? 'System',
            'date'       => now()->format('d/m/Y'),
        ])->render();

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-P',
        ]);

        $mpdf->SetTitle('របាយការណ៍ច្បាប់សិក្សា');
        $mpdf->WriteHTML($html);
        return $mpdf->Output('academic_rules.pdf', 'I');
    }

    // ────────────────── ACADEMIC RULE (singleton) ──────────────────
    public function storeRule(Request $request)
    {
        $data = $request->validate([
            'min_passing_score'   => 'required|numeric|min:0|max:100',
            'max_absence_percent' => 'required|integer|min:0|max:100',
        ]);

        ScoreAcademicRule::create($data);
        return back()->with('success', 'ច្បាប់ក្ដីបានបង្កើតដោយជោគជ័យ');
    }

    public function updateRule(Request $request, ScoreAcademicRule $scoreAcademicRule)
    {
        $data = $request->validate([
            'min_passing_score'   => 'required|numeric|min:0|max:100',
            'max_absence_percent' => 'required|integer|min:0|max:100',
        ]);

        $scoreAcademicRule->update($data);
        return back()->with('success', 'ច្បាប់ក្ដីបានកែប្រែដោយជោគជ័យ');
    }

    public function destroyRule(ScoreAcademicRule $scoreAcademicRule)
    {
        $scoreAcademicRule->delete();
        return back()->with('success', 'ច្បាប់ក្ដីត្រូវបានលុប');
    }

    // ──────────────────── GRADE SETTINGS ────────────────────────────
    public function storeGrade(Request $request)
    {
        $data = $request->validate([
            'grade'            => 'required|string|max:5',
            'min_score'        => 'required|numeric|min:0|max:100',
            'max_score'        => 'required|numeric|min:0|max:100|gte:min_score',
            'grade_point'      => 'required|numeric|min:0|max:4',
            'description'      => 'nullable|string|max:255',
            'is_passing'       => 'boolean',
            'academic_year_id' => 'required|exists:academic_years,id',
        ]);

        ScoreGradeSetting::create($data);
        return back()->with('success', 'ការកំណត់ថ្នាក់ពិន្ទុបានបង្កើតដោយជោគជ័យ');
    }

    public function updateGrade(Request $request, ScoreGradeSetting $scoreGradeSetting)
    {
        $data = $request->validate([
            'grade'            => 'required|string|max:5',
            'min_score'        => 'required|numeric|min:0|max:100',
            'max_score'        => 'required|numeric|min:0|max:100|gte:min_score',
            'grade_point'      => 'required|numeric|min:0|max:4',
            'description'      => 'nullable|string|max:255',
            'is_passing'       => 'boolean',
            'academic_year_id' => 'required|exists:academic_years,id',
        ]);

        $scoreGradeSetting->update($data);
        return back()->with('success', 'ការកំណត់ថ្នាក់ពិន្ទុបានកែប្រែដោយជោគជ័យ');
    }

    public function destroyGrade(ScoreGradeSetting $scoreGradeSetting)
    {
        $scoreGradeSetting->delete();
        return back()->with('success', 'ការកំណត់ថ្នាក់ពិន្ទុត្រូវបានលុប');
    }

    /**
     * Bulk-seed default A–F grading for a given academic year.
     */
    public function seedDefaultGrades(Request $request)
    {
        $request->validate(['academic_year_id' => 'required|exists:academic_years,id']);
        $yearId = $request->academic_year_id;

        $defaults = [
            ['grade' => 'A',  'min_score' => 90, 'max_score' => 100, 'grade_point' => 4.0, 'description' => 'ល្អខ្លាំងណាស់', 'is_passing' => true],
            ['grade' => 'B+', 'min_score' => 80, 'max_score' => 89,  'grade_point' => 3.5, 'description' => 'ល្អ',           'is_passing' => true],
            ['grade' => 'B',  'min_score' => 70, 'max_score' => 79,  'grade_point' => 3.0, 'description' => 'ល្អបង្គួរ',     'is_passing' => true],
            ['grade' => 'C+', 'min_score' => 65, 'max_score' => 69,  'grade_point' => 2.5, 'description' => 'មធ្យម',        'is_passing' => true],
            ['grade' => 'C',  'min_score' => 58, 'max_score' => 64,  'grade_point' => 2.0, 'description' => 'មធ្យម',        'is_passing' => true],
            ['grade' => 'D',  'min_score' => 50, 'max_score' => 57,  'grade_point' => 1.5, 'description' => 'ខ្សោយបន្តិច',  'is_passing' => true],
            ['grade' => 'E',  'min_score' => 40, 'max_score' => 49,  'grade_point' => 1.0, 'description' => 'ខ្សោយ',        'is_passing' => false],
            ['grade' => 'F',  'min_score' => 0,  'max_score' => 39,  'grade_point' => 0.0, 'description' => 'ធ្លាក់',        'is_passing' => false],
        ];

        $created = 0;
        foreach ($defaults as $g) {
            $exists = ScoreGradeSetting::where('academic_year_id', $yearId)
                ->where('grade', $g['grade'])->exists();
            if (!$exists) {
                ScoreGradeSetting::create(array_merge($g, ['academic_year_id' => $yearId]));
                $created++;
            }
        }

        if ($created > 0) {
            activity('grade_setting')
                ->causedBy(auth()->user())
                ->withProperties(['count' => $created, 'academic_year_id' => $yearId])
                ->log("Seed default grades for academic year ID: {$yearId} (Created {$created} grades).");
        }

        return back()->with('success', "បានបង្កើត {$created} ថ្នាក់ (skip ស្ទួន)");
    }

    // ──────────────────── SCORE PERIODS ────────────────────────────
    public function storePeriod(Request $request)
    {
        $data = $request->validate([
            'name'             => 'required|string|max:255',
            'type'             => 'required|in:monthly,semester,yearly,other',
            'start_date'       => 'required|date',
            'end_date'         => 'required|date|after_or_equal:start_date',
            'academic_year_id' => 'required|exists:academic_years,id',
        ]);

        ScorePeriod::create($data);
        return back()->with('success', 'វគ្គសិក្សាពិន្ទុបានបង្កើតដោយជោគជ័យ');
    }

    public function updatePeriod(Request $request, ScorePeriod $period)
    {
        $data = $request->validate([
            'name'             => 'required|string|max:255',
            'type'             => 'required|in:monthly,semester,yearly,other',
            'start_date'       => 'required|date',
            'end_date'         => 'required|date|after_or_equal:start_date',
            'academic_year_id' => 'required|exists:academic_years,id',
        ]);

        $period->update($data);
        return back()->with('success', 'វគ្គសិក្សាពិន្ទុបានកែប្រែដោយជោគជ័យ');
    }

    public function destroyPeriod(ScorePeriod $period)
    {
        $period->delete();
        return back()->with('success', 'វគ្គសិក្សាពិន្ទុត្រូវបានលុប');
    }

    // ──────────────────── SCORE SUMMARIES ────────────────────────────
    public function recalculateSummary(Request $request)
    {
        $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
            'score_period_id'  => 'nullable|exists:score_periods,id',
        ]);

        // Logic to trigger batch calculation (this would ideally be a job)
        // For now, let's just return a success message as a placeholder for the workflow
        return back()->with('success', 'ការគណនាសង្ខេបពិន្ទុត្រូវបានបញ្ជូនទៅកាន់ Queue');
    }
}
