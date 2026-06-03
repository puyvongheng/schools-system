<?php

namespace App\Http\Controllers\Educational\Evaluation;

use App\Http\Controllers\Controller;
use App\Models\Educational\Evaluation\EvaluationReport;
use Illuminate\Http\Request;
use Inertia\Inertia;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Services\PdfService;


class EvaluationReportController extends Controller implements HasMiddleware
{


    public static function middleware(): array
    {
        return [
            new Middleware('permission:evaluations.evaluationreports.view', only: ['index', 'export']),
            new Middleware('permission:evaluations.evaluationreports.edit', only: ['updateStatus']),
            new Middleware('permission:evaluations.evaluationreports.delete', only: ['destroy']),
            new Middleware('auth', only: ['publicCreate', 'store']),
        ];
    }
    public function index(Request $request)
    {



        $getReports = function() use ($request) {
            $query = EvaluationReport::with(['user.userInformation']);

            if ($request->status) {
                $query->where('status', $request->status);
            }
            if ($request->category) {
                $query->where('category', $request->category);
            }

            return $query->latest()->paginate(15);
        };

        return Inertia::render('Educational/Evaluation/Reports/Index', [
            'reports' => Inertia::defer($getReports),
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
            $report = EvaluationReport::createWithSpamCheck([
                'user_id' => auth()->id(),
                'title' => $request->title,
                'description' => $request->description,
                'category' => $request->category,
                'priority' => $request->priority,
                'is_encrypted' => $request->is_encrypted ?? false,
                'status' => 'pending',
            ]);

            // Notify Admins via Telegram
            try {
                $adminTelegramChatIds = \App\Models\UserInformation\UserInformation::whereHas('user', function ($q) {
                    $q->whereHas('roles', function ($sq) {
                        $sq->whereIn('name', ['Admin', 'Super-Admin']);
                    });
                })->whereNotNull('telegram_chat_id')->pluck('telegram_chat_id');

                if ($adminTelegramChatIds->isNotEmpty()) {
                    $chatIds = \App\Models\UserInformation\TelegramChat::whereIn('id', $adminTelegramChatIds)->pluck('chat_id')->toArray();
                    
                    $user = auth()->user();
                    $userName = $user->userInformation->full_name ?? $user->name ?? $user->email;

                    foreach ($chatIds as $chatId) {
                        \App\Jobs\SendTelegramNotification::dispatch(
                            \App\Services\Notification\TelegramFluent::make()
                                ->chat($chatId)
                                ->nav(['Evaluation', 'System Issue'])
                                ->title('🔔 New Issue Reported')
                                ->subtitle("By: {$userName}")
                                ->kv('Category', $request->category)
                                ->kv('Priority', $request->priority)
                                ->message("<b>Title:</b> {$request->title}\n\n<b>Description:</b>\n" . (strlen($request->description) > 300 ? substr($request->description, 0, 300) . '...' : $request->description))
                                ->buttons([
                                    ['text' => '🔍 View Reports', 'url' => route('evaluation.reports.index')]
                                ])
                                ->footer('Report Management System')
                        );
                    }
                }
            } catch (\Exception $notifyEx) {
                \Log::error("Failed to send Telegram notification for issue report: " . $notifyEx->getMessage());
            }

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

    public function export(Request $request)
    {
        $format = $request->format ?? 'xlsx';
        $filename = 'evaluation_issues_' . date('Y-m-d_His');

        $query = EvaluationReport::with(['user.userInformation']);

        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->category) {
            $query->where('category', $request->category);
        }

        $reports = $query->latest()->get();

        if ($format === 'pdf') {
            $html = view('Educational.pdf.evaluation.issues_report', [
                'reports' => $reports,
                'exportedBy' => auth()->user()->email ?? 'System',
                'date' => now()->format('d/m/Y'),
            ])->render();

            $mpdf = PdfService::createMpdf(['format' => 'A4-L']);
            $mpdf->SetTitle('របាយការណ៍បញ្ហា និងមតិកែលម្អ');
            $mpdf->WriteHTML($html);
            return $mpdf->Output($filename . '.pdf', 'I');
        }

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\EvaluationIssueExport($reports), 
            $filename . '.' . $format,
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX
        );
    }
}
