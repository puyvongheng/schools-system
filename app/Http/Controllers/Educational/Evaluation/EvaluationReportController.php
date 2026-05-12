<?php

namespace App\Http\Controllers\Educational\Evaluation;

use App\Http\Controllers\Controller;
use App\Models\Educational\Evaluation\EvaluationReport;
use Illuminate\Http\Request;
use Inertia\Inertia;

class EvaluationReportController extends Controller
{
    public function index(Request $request)
    {
        $query = EvaluationReport::with(['user.userInformation']);

        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->category) {
            $query->where('category', $request->category);
        }

        $reports = $query->latest()->paginate(15);
        return Inertia::render('Educational/Evaluation/Reports/Index', [
            'reports' => $reports,
            'filters' => $request->only(['status', 'category']),
        ]);
    }

    public function publicCreate()
    {
        $myReports = [];
        if (auth()->check()) {
            $token = EvaluationReport::generateHashedToken(auth()->id());
            $myReports = EvaluationReport::where(function ($q) use ($token) {
                $q->where('user_id', auth()->id())
                    ->orWhere('hashed_user_token', $token);
            })
                ->latest()
                ->take(10)
                ->get();
        }

        return Inertia::render('Educational/Evaluation/Reports/PublicCreate', [
            'myReports' => $myReports
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'category' => 'required|string',
            'priority' => 'required|string',
        ]);

        try {
            EvaluationReport::createWithSpamCheck([
                'user_id' => auth()->id(),
                'title' => $request->title,
                'description' => $request->description,
                'category' => $request->category,
                'priority' => $request->priority,
                'is_encrypted' => $request->is_encrypted ?? false,
                'status' => 'pending',
            ]);

            return back()->with('success', 'របាយការណ៍របស់អ្នកត្រូវបានបញ្ជូនដោយជោគជ័យ។ (Report submitted successfully)');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function updateStatus(Request $request, EvaluationReport $report)
    {
        $request->validate([
            'status' => 'required|string',
            'resolution_note' => 'nullable|string',
        ]);

        $report->update([
            'status' => $request->status,
            'resolution_note' => $request->resolution_note,
        ]);

        return back()->with('success', 'បច្ចុប្បន្នភាពស្ថានភាពទទួលបានជោគជ័យ។ (Status updated successfully)');
    }

    public function destroy(EvaluationReport $report)
    {
        $report->delete();
        return back()->with('success', 'របាយការណ៍ត្រូវបានលុប។ (Report deleted)');
    }
}
