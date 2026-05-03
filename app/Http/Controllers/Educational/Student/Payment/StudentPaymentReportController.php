<?php

namespace App\Http\Controllers\Educational\Student\Payment;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Educational\Student\StudentPayment;
use App\Models\Educational\Structure\Major;
use App\Services\PdfService;
use Carbon\Carbon;

class StudentPaymentReportController extends Controller
{
    public function report(Request $request)
    {
        $latestIds = StudentPayment::select(DB::raw('MAX(id) as id'))->groupBy('student_enrollment_id');
        $query = StudentPayment::whereIn('id', $latestIds);

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->student_id);
        }
        if ($request->filled('major_id')) {
            $query->where('major_id', $request->major_id);
        }
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('payment_date', [
                Carbon::parse($request->from_date)->startOfDay(),
                Carbon::parse($request->to_date)->endOfDay(),
            ]);
        }

        $summary = [
            'total_due' => (float) $query->sum('amount_due'),
            'total_paid' => (float) $query->sum('amount_paid'),
            'total_balance' => (float) $query->sum('balance'),
            'count' => $query->count(),
        ];

        return response()->json([
            'success' => true,
            'summary' => $summary,
        ]);
    }

    public function taxReport(Request $request)
    {
        $latestIds = StudentPayment::select(DB::raw('MAX(id)'))->groupBy('student_enrollment_id');
        $payments = StudentPayment::filter($request->all())->whereIn('id', $latestIds)->get();

        $totalRevenue = (float) $payments->sum('amount_paid');
        $taxData = [
            'revenue' => $totalRevenue,
            'vat' => $totalRevenue * 0.10,
            'ptoi' => $totalRevenue * 0.01,
            'estimated_profit' => $totalRevenue * 0.3,
            'toi' => ($totalRevenue * 0.3) * 0.20,
            'wht' => $totalRevenue * 0.15,
            'monthly_tax' => ($totalRevenue * 0.10) + ($totalRevenue * 0.01),
            'yearly_tax' => ($totalRevenue * 0.3) * 0.20,
        ];

        $html = view('Educational.pdf.tax-declaration', [
            'taxData' => $taxData,
            'payments' => $payments,
            'date' => now()->format('d/m/Y'),
            'exportedBy' => auth()->user()->name ?? auth()->user()->email,
            'filters' => $request->all(),
        ])->render();

        return $this->generateMpdf($html, 'tax_declaration_report.pdf', 'A4');
    }

    public function collectionReport(Request $request)
    {
        $mode = $request->input('mode', 'daily');
        $query = StudentPayment::filter($request->all());

        if ($mode == 'monthly') {
            $data = $query->select(
                DB::raw('DATE_FORMAT(payment_date, "%Y-%m") as period'),
                DB::raw('sum(amount_paid) as total_collected'),
                DB::raw('count(*) as transaction_count')
            )
            ->groupBy('period')->orderBy('period', 'desc')->get();
        } else {
            $data = $query->select(
                DB::raw('DATE(payment_date) as period'),
                DB::raw('sum(amount_paid) as total_collected'),
                DB::raw('count(*) as transaction_count')
            )
            ->groupBy('period')->orderBy('period', 'desc')->get();
        }

        $html = view('Educational.pdf.collection-report', [
            'data' => $data,
            'mode' => $mode,
            'date' => now()->format('d/m/Y'),
            'exportedBy' => auth()->user()->name,
        ])->render();

        return $this->generateMpdf($html, 'collection_report.pdf', 'A4');
    }

    public function statusReport(Request $request)
    {
        $status = $request->input('status', 'paid');
        $latestIds = StudentPayment::select(DB::raw('MAX(id)'))->groupBy('student_enrollment_id');
        
        $payments = StudentPayment::whereIn('id', $latestIds)
            ->when($status == 'paid', fn($q) => $q->where('payment_status', 'paid'))
            ->when($status == 'unpaid', fn($q) => $q->where('balance', '>', 0))
            ->with(['student.userInformation', 'enrollment.curriculum.majorDegreeLevel.major'])
            ->get();

        $html = view('Educational.pdf.status-report', [
            'payments' => $payments,
            'status' => $status,
            'date' => now()->format('d/m/Y'),
            'exportedBy' => auth()->user()->name,
        ])->render();

        return $this->generateMpdf($html, 'student_status_report.pdf', 'A4');
    }

    public function semesterReport(Request $request)
    {
        $latestIds = StudentPayment::select(DB::raw('MAX(id)'))->groupBy('student_enrollment_id');
        $payments = StudentPayment::whereIn('id', $latestIds)
            ->with(['student.userInformation', 'enrollment.curriculum.semester'])
            ->get()
            ->groupBy(fn($p) => $p->enrollment->curriculum->semester->name ?? 'Unknown Semester');

        $html = view('Educational.pdf.semester-report', [
            'groupedData' => $payments,
            'date' => now()->format('d/m/Y'),
            'exportedBy' => auth()->user()->name,
        ])->render();

        return $this->generateMpdf($html, 'semester_payment_report.pdf', 'A4');
    }

    public function summaryMajorPdf(Request $request)
    {
        $latestIds = StudentPayment::select(DB::raw('MAX(id)'))->groupBy('student_enrollment_id');
        $groupedData = StudentPayment::filter($request->all())
            ->whereIn('student_payments.id', $latestIds)
            ->join('student_enrollments', 'student_enrollments.id', '=', 'student_payments.student_enrollment_id')
            ->join('curriculums', 'curriculums.id', '=', 'student_enrollments.curriculum_id')
            ->join('major_degree_levels', 'major_degree_levels.id', '=', 'curriculums.major_degree_level_id')
            ->select('student_payments.*', 'major_degree_levels.major_id')
            ->with(['student.userInformation', 'enrollment.curriculum.majorDegreeLevel.major'])
            ->get()
            ->groupBy('major_id');

        $majors = Major::whereIn('id', $groupedData->keys())->get();

        $html = view('Educational.pdf.payments-summary-major', [
            'groupedData' => $groupedData,
            'majors' => $majors,
            'date' => now()->format('d/m/Y'),
            'exportedBy' => auth()->user()->name ?? auth()->user()->email,
        ])->render();

        return $this->generateMpdf($html, 'payments_summary_by_major.pdf', 'A4');
    }

    public function overdueReport(Request $request)
    {
        $latestIds = StudentPayment::select(DB::raw('MAX(id)'))->groupBy('student_enrollment_id');
        $payments = StudentPayment::whereIn('id', $latestIds)
            ->where('balance', '>', 0)
            ->where('payment_date', '<', now()->subDays(30)) // Example: overdue if > 30 days since last payment
            ->with(['student.userInformation', 'enrollment.curriculum.majorDegreeLevel.major'])
            ->get();

        $html = view('Educational.pdf.overdue-report', [
            'payments' => $payments,
            'date' => now()->format('d/m/Y'),
            'exportedBy' => auth()->user()->name,
        ])->render();

        return $this->generateMpdf($html, 'overdue_payment_report.pdf', 'A4');
    }

    private function generateMpdf($html, $filename, $format = 'A4-L')
    {
        $mpdf = PdfService::createMpdf([
            'format' => $format,
            'margin_top' => 15,
            'margin_bottom' => 15,
        ]);
        $mpdf->WriteHTML($html);
        return $mpdf->Output($filename, 'I');
    }
}
