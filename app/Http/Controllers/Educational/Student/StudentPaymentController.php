<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,Schema};

use App\Models\Educational\Student\{StudentPayment, StudentEnrollment};
use App\Models\Educational\Structure\Major;

use Carbon\Carbon;
use Inertia\Inertia; 


//  this conteroller for page playment log

class StudentPaymentController extends Controller
{
   
    public function index(Request $request)
    {
        $latestIds = StudentPayment::select(DB::raw('MAX(id)'))->groupBy('student_enrollment_id');

        $payments = StudentPayment::filter($request->all())
            ->with([
                'student:id,code,user_information_id',
                'student.userInformation',
                'enrollment.curriculum.majorDegreeLevel.major:id,name',
                'enrollment.curriculum.majorDegreeLevel.degreeLevel:id,name',
                'enrollment.curriculum.academicYear:id,name',
                'enrollment.curriculum.generation:id,name',
                'enrollment.curriculum.studyShift:id,name',
                'paymentMethod:id,name,icon',
                'enrollment',
                'enrollment.curriculum',
                'registration'
            ])
            ->whereIn('student_payments.id', $latestIds)
            ->latest()
            ->paginate($request->input('per_page', 20))
            ->withQueryString();

        $summary = $this->calculateSummary($request);

        return Inertia::render('Educational/Student/Payment/Index', [
            'payments' => $payments,
            'summary' => $summary,
            'filters' => $request->all(),
            'options' => [
                'majors' => \App\Models\Educational\Structure\Major::select('id', 'name')->get(),
                'degreeLevels' => \App\Models\Educational\Structure\DegreeLevel::select('id', 'name')->get(),
                'paymentMethods' => \App\Models\Payment\PaymentMethod::select('id', 'name', 'icon')->get(),
            ]
        ]);
    }

    public function debts(Request $request)
    {
        // Find students who have an overall balance > 0 across ALL their registrations
        $query = \App\Models\Educational\Student\Student::with([
            'userInformation',
            'latestEnrollment.curriculum.majorDegreeLevel.major:id,name',
            'latestEnrollment.curriculum.majorDegreeLevel.degreeLevel:id,name',
            'latestEnrollment.curriculum.academicYear:id,name'
        ])
        ->whereHas('registrations')
        ->withSum('registrations', 'final_fee')
        ->withSum(['payments' => function($q) {
            $q->whereIn('verify_status', ['verified', 'pending']);
        }], 'amount_paid')
        ->havingRaw('COALESCE(registrations_sum_final_fee, 0) > COALESCE(payments_sum_amount_paid, 0)');

        // Search options
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('code', 'like', "%$search%")
                  ->orWhereHas('userInformation', function($u) use ($search) {
                      $u->where('first_name', 'like', "%$search%")
                        ->orWhere('last_name', 'like', "%$search%");
                  });
            });
        }
 
        // Sorting
        $sortField = $request->input('sort_field', 'registrations_sum_final_fee');
        $sortOrder = $request->input('sort_order', 'descend') === 'ascend' ? 'asc' : 'desc';

        if ($sortField === 'balance') {
            $query->orderByRaw('(COALESCE(registrations_sum_final_fee, 0) - COALESCE(payments_sum_amount_paid, 0)) ' . $sortOrder);
        } else {
            $query->orderBy($sortField, $sortOrder);
        }

        $debts = $query->paginate($request->input('per_page', 20))->withQueryString();

        // Transform collection to add 'balance' and 'amount_due' properties matching the UI expectations
        $debts->getCollection()->transform(function($student) {
            $totalFee = (float) $student->registrations_sum_final_fee;
            $totalPaid = (float) $student->payments_sum_amount_paid;
            
            $student->amount_due = $totalFee;
            $student->balance = max(0, $totalFee - $totalPaid);
            
            // Format for UI specifically (We replace `record.student` access with just `record` in Vue)
            return clone $student; 
        });

        // Summary calculations for the footer
        $allDebtorsForSummary = (clone $query)->get();
        $debtSummary = [
            'total' => $allDebtorsForSummary->count(),
            'total_balance' => $allDebtorsForSummary->sum(fn($s) => max(0, (float)$s->registrations_sum_final_fee - (float)$s->payments_sum_amount_paid)),
            'by_year' => $allDebtorsForSummary->groupBy(fn($s) => $s->latestEnrollment?->curriculum?->academicYear?->name ?? 'N/A')
                ->map(fn($group) => $group->count()),
            'by_major' => $allDebtorsForSummary->groupBy(fn($s) => $s->latestEnrollment?->curriculum?->majorDegreeLevel?->major?->name ?? 'N/A')
                ->map(fn($group) => $group->count()),
            'by_level' => $allDebtorsForSummary->groupBy(fn($s) => $s->latestEnrollment?->curriculum?->year_level ?? 'N/A')
                ->map(fn($group) => "ឆ្នាំទី " . $group->count()), // Changed to keep format simple
        ];
        // Re-format by_level for clarity
        $debtSummary['by_level'] = $allDebtorsForSummary->groupBy(fn($s) => $s->latestEnrollment?->curriculum?->year_level ?? 'N/A')
            ->map(fn($group) => $group->count());

        return Inertia::render('Educational/Student/Payment/DebtList', [
            'debts' => $debts,
            'debtSummary' => $debtSummary,
            'filters' => $request->all(),
            'options' => [
                'majors' => \App\Models\Educational\Structure\Major::select('id', 'name')->get(),
                'degreeLevels' => \App\Models\Educational\Structure\DegreeLevel::select('id', 'name')->get(),
            ]
        ]);
    }

    private function calculateSummary(Request $request)
    {
        $latestIds = StudentPayment::select(DB::raw('MAX(id)'))->groupBy('student_enrollment_id');
$query = StudentPayment::filter($request->all())->whereIn('student_payments.id', $latestIds);

        // 1. Basic Totals
        $totals = [
            'total_due'     => (float) $query->sum('amount_due'),
            'total_paid'    => (float) $query->sum('amount_paid'),
            'total_balance' => (float) $query->sum('balance'),
        ];

        // 2. Status Breakdown
        $statusBreakdown = (clone $query)
            ->select('payment_status', DB::raw('count(*) as count'), DB::raw('sum(amount_paid) as total'))
            ->groupBy('payment_status')
            ->get();

        // 3. Payment Method Breakdown
        $methodBreakdown = (clone $query)
            ->select('payment_method_id', DB::raw('count(*) as count'), DB::raw('sum(amount_paid) as total'))
            ->with('paymentMethod')
            ->groupBy('payment_method_id')
            ->get();

        // 4. Major Breakdown (Top 5)
        $majorBreakdown = (clone $query)
            ->join('student_enrollments', 'student_enrollments.id', '=', 'student_payments.student_enrollment_id')
            ->join('curriculums', 'curriculums.id', '=', 'student_enrollments.curriculum_id')
            ->join('major_degree_levels', 'major_degree_levels.id', '=', 'curriculums.major_degree_level_id')
            ->select('major_degree_levels.major_id', DB::raw('count(student_payments.id) as count'), DB::raw('sum(student_payments.amount_paid) as total'))
            ->with(['enrollment.curriculum.majorDegreeLevel.major:id,name'])
            ->groupBy('major_degree_levels.major_id')
            ->orderBy('total', 'desc')
            ->limit(5)
            ->get();

        return array_merge($totals, [
            'status_breakdown' => $statusBreakdown,
            'method_breakdown' => $methodBreakdown,
            'major_breakdown'  => $majorBreakdown,
        ]);
    }

    public function pdf(Request $request)
    {
        $data = $this->prepareExportData($request);
        $html = view('Educational.pdf.payments', $data)->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_top' => 15,
            'margin_bottom' => 15,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => ['R' => 'KhmerOSbattambang.ttf', 'useOTL' => 0xFF],
                'muol' => ['R' => 'KHMMOOL.TTF', 'useOTL' => 0xFF],
            ],
        ]);

        $mpdf->WriteHTML($html);
        return $mpdf->Output('payments_report.pdf', 'I');
    }

    public function excle(Request $request)
    {
        $data = $this->prepareExportData($request);
        $html = view('Educational.pdf.payments', $data)->render();

        $filename = 'payments_' . now()->format('Ymd_His') . '.xls';
        return response("\xEF\xBB\xBF" . $html)
            ->header('Content-Type', 'application/vnd.ms-excel')
            ->header('Content-Disposition', "attachment; filename=\"$filename\"");
    }

    public function csv(Request $request)
    {
        $data = $this->prepareExportData($request);
        $filename = 'payments_' . now()->format('Ymd_His') . '.csv';

        return response()->stream(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['ID', 'Date', 'Code', 'Student', 'Major', 'Due', 'Paid', 'Balance', 'Status']);

            foreach ($data['payments'] as $p) {
                fputcsv($handle, [
                    $p->id,
                    $p->payment_date->format('Y-m-d'),
                    $p->student->code ?? '-',
                    $p->student->userInformation->full_name ?? '-',
                    $p->major->name ?? '-',
                    $p->amount_due,
                    $p->amount_paid,
                    $p->balance,
                    $p->payment_status
                ]);
            }
            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ]);
    }

    public function taxReport(Request $request)
    {
        $latestIds = StudentPayment::select(DB::raw('MAX(id)'))->groupBy('student_enrollment_id');
        $payments = StudentPayment::filter($request->all())
            ->whereIn('id', $latestIds)
            ->get();

        $totalRevenue = (float) $payments->sum('amount_paid');
        
        // Cambodia Tax Rules (Example Rates)
        $vatRate = 0.10; // 10%
        $ptoiRate = 0.01; // 1% Prepayment of Tax on Income
        $toiRate = 0.20; // 20% Tax on Income (Profit based, simplified here)
        
        $taxData = [
            'revenue' => $totalRevenue,
            'vat' => $totalRevenue * $vatRate,
            'ptoi' => $totalRevenue * $ptoiRate,
            'estimated_profit' => $totalRevenue * 0.3, // Example 30% profit margin
            'toi' => ($totalRevenue * 0.3) * $toiRate,
            'wht' => $totalRevenue * 0.15, // Example Withholding Tax
            'monthly_tax' => ($totalRevenue * $vatRate) + ($totalRevenue * $ptoiRate),
            'yearly_tax' => ($totalRevenue * 0.3) * $toiRate,
        ];

        $html = view('Educational.pdf.tax-declaration', [
            'taxData'    => $taxData,
            'payments'   => $payments,
            'date'       => now()->format('d/m/Y'),
            'exportedBy' => auth()->user()->name ?? auth()->user()->email,
            'filters'    => $request->all(),
        ])->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_top' => 15,
            'margin_bottom' => 15,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => ['R' => 'KhmerOSbattambang.ttf', 'useOTL' => 0xFF],
                'muol' => ['R' => 'KHMMOOL.TTF', 'useOTL' => 0xFF],
            ],
        ]);

        $mpdf->WriteHTML($html);
        return $mpdf->Output('tax_declaration_report.pdf', 'I');
    }

    public function collectionReport(Request $request)
    {
        $mode = $request->input('mode', 'daily'); // daily or monthly
        $query = StudentPayment::filter($request->all());

        if ($mode == 'monthly') {
            $data = $query->select(
                DB::raw('DATE_FORMAT(payment_date, "%Y-%m") as period'),
                DB::raw('sum(amount_paid) as total_collected'),
                DB::raw('count(*) as transaction_count')
            )
            ->groupBy('period')
            ->orderBy('period', 'desc')
            ->get();
        } else {
            $data = $query->select(
                DB::raw('DATE(payment_date) as period'),
                DB::raw('sum(amount_paid) as total_collected'),
                DB::raw('count(*) as transaction_count')
            )
            ->groupBy('period')
            ->orderBy('period', 'desc')
            ->get();
        }

        $html = view('Educational.pdf.collection-report', [
            'data'       => $data,
            'mode'       => $mode,
            'date'       => now()->format('d/m/Y'),
            'exportedBy' => auth()->user()->name,
        ])->render();

        return $this->generateMpdf($html, 'collection_report.pdf', 'A4');
    }

    public function statusReport(Request $request) // ✅ សិស្សបង់ប្រាក់ vs មិនទាន់បង់
    {
        $status = $request->input('status', 'paid'); // paid, partial, unpaid
        $latestIds = StudentPayment::select(DB::raw('MAX(id)'))->groupBy('student_enrollment_id');
        
        $payments = StudentPayment::whereIn('id', $latestIds)
            ->when($status == 'paid', fn($q) => $q->where('payment_status', 'paid'))
            ->when($status == 'unpaid', fn($q) => $q->where('balance', '>', 0))
            ->with(['student.userInformation', 'enrollment.curriculum.majorDegreeLevel.major'])
            ->get();

        $html = view('Educational.pdf.status-report', [
            'payments'   => $payments,
            'status'     => $status,
            'date'       => now()->format('d/m/Y'),
            'exportedBy' => auth()->user()->name,
        ])->render();

        return $this->generateMpdf($html, 'student_status_report.pdf', 'A4');
    }

    public function semesterReport(Request $request) // 📅 បង់តាមឆមាស
    {
        $latestIds = StudentPayment::select(DB::raw('MAX(id)'))->groupBy('student_enrollment_id');
        $payments = StudentPayment::whereIn('id', $latestIds)
            ->with(['student.userInformation', 'enrollment.curriculum.semester'])
            ->get()
            ->groupBy(function($p) {
                return $p->enrollment->curriculum->semester->name ?? 'Unknown Semester';
            });

        $html = view('Educational.pdf.semester-report', [
            'groupedData' => $payments,
            'date'        => now()->format('d/m/Y'),
            'exportedBy'  => auth()->user()->name,
        ])->render();

        return $this->generateMpdf($html, 'semester_payment_report.pdf', 'A4');
    }

    private function generateMpdf($html, $filename, $format = 'A4-L')
    {
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => $format,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'fontdata' => [
                'battambang' => ['R' => 'KhmerOSbattambang.ttf', 'useOTL' => 0xFF],
                'muol' => ['R' => 'KHMMOOL.TTF', 'useOTL' => 0xFF],
            ],
        ]);

        $mpdf->WriteHTML($html);
        return $mpdf->Output($filename, 'I');
    }

    public function summaryMajorPdf(Request $request)
    {
        $latestIds = StudentPayment::select(DB::raw('MAX(id)'))->groupBy('student_enrollment_id');
// After:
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
            'majors'      => $majors,
            'summary'     => $this->calculateSummary($request),
            'date'        => now()->format('d/m/Y'),
            'exportedBy'  => auth()->user()->name ?? auth()->user()->email,
        ])->render();

        return $this->generateMpdf($html, 'payments_summary_by_major.pdf', 'A4');
    }

    public function overdueReport(Request $request) // ⏰ ផុតកំណត់បង់
    {
        $latestIds = StudentPayment::select(DB::raw('MAX(id)'))->groupBy('student_enrollment_id');
        $payments = StudentPayment::whereIn('id', $latestIds)
            ->where('balance', '>', 0)
            ->where('date_due', '<', now())
            ->with(['student.userInformation', 'enrollment.curriculum.majorDegreeLevel.major'])
            ->get();

        $html = view('Educational.pdf.overdue-report', [
            'payments'   => $payments,
            'date'       => now()->format('d/m/Y'),
            'exportedBy' => auth()->user()->name,
        ])->render();

        return $this->generateMpdf($html, 'overdue_payment_report.pdf', 'A4');
    }

    private function prepareExportData(Request $request)
    {
        $latestIds = StudentPayment::select(DB::raw('MAX(id)'))->groupBy('student_enrollment_id');
        $payments = StudentPayment::filter($request->all())
            ->with(['student.userInformation', 'enrollment.curriculum.majorDegreeLevel.major'])
            ->whereIn('id', $latestIds)
            ->latest()
            ->get();

        return [
            'payments'   => $payments,
            'summary'    => $this->calculateSummary($request),
            'filters'    => $request->all(),
            'exportedBy' => auth()->user()->name ?? auth()->user()->email,
            'date'       => now()->format('d/m/Y'),
        ];
    }



    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'student_enrollment_id' => 'required|exists:student_enrollments,id',
            'amount_due' => 'required|numeric|min:0',
            'amount_paid' => 'required|numeric|min:0',
            'payment_status' => 'required|string',
            'payment_method' => 'nullable|string',
            'transaction_ref' => 'nullable|string',
            'payment_date' => 'nullable|date',
        ]);

        $enrollment = StudentEnrollment::findOrFail($validated['student_enrollment_id']);
        
        $validated['balance'] = $validated['amount_due'] - $validated['amount_paid'];
        $validated['created_by'] = Auth::id();
        $validated['payment_date'] = $validated['payment_date'] ?? now();
        $validated['transaction_ref'] = $validated['transaction_ref'] ?? ('PAY-' . strtoupper(uniqid()));

        $payment = StudentPayment::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Student payment recorded successfully.',
            'data' => $payment->load(['student', 'enrollment.curriculum.majorDegreeLevel.major']),
        ], 201);
    }


    public function update(Request $request, $id)
    {
        $payment = StudentPayment::findOrFail($id);

        $validated = $request->validate([
            'amount_due' => 'nullable|numeric|min:0',
            'amount_paid' => 'nullable|numeric|min:0',
            'payment_status' => 'nullable|string',
            'payment_method' => 'nullable|string',
            'payment_method_id' => 'nullable|integer|exists:payment_methods,id',
            'transaction_ref' => 'nullable|string',
            'payment_date' => 'nullable|date',
            'remarks' => 'nullable|string',
            'verify_status' => 'nullable|string',
            'receipt_image' => 'nullable|image|max:2048'
        ]);

        if (isset($validated['amount_due']) && isset($validated['amount_paid'])) {
            $validated['balance'] = $validated['amount_due'] - $validated['amount_paid'];
        }

        if ($request->hasFile('receipt_image')) {
            // Delete old if exists
            if ($payment->receipt_image) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($payment->receipt_image);
            }
            $path = $request->file('receipt_image')->store('payments/receipts', 'public');
            $validated['receipt_image'] = $path;
        }

        if (isset($validated['verify_status']) && $validated['verify_status'] === 'verified') {
            $validated['verified_by'] = Auth::id();
            $validated['verified_at'] = now();
        }

        $payment->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Payment updated successfully.',
            'data' => $payment->load(['student.userInformation', 'enrollment.curriculum.majorDegreeLevel.major']),
        ]);
    }

    public function show($id)
    {
        $payment = StudentPayment::with([
            'student.userInformation',
            'student.latestEnrollment.curriculum.majorDegreeLevel.major',
            'student.latestEnrollment.curriculum.academicYear',
            'student.latestEnrollment.curriculum.semester',
            'student.latestEnrollment.curriculum.studyShift',
            'enrollment.curriculum.majorDegreeLevel.major',
            'enrollment.curriculum.academicYear',
            'enrollment.curriculum.studyShift',
            'enrollment.generation',
            'paymentMethod',
            'registration.majorDegreeLevel.major',
            'registration.majorDegreeLevel.degreeLevel',
            'registration.academicYear',
            'createdBy'
        ])->findOrFail($id);

        // Get all payments for this registration as history
        $history = StudentPayment::where('student_registration_id', $payment->student_registration_id)
            ->where('id', '!=', $payment->id) // Exclude current record from history list
            ->with('paymentMethod')
            ->orderBy('payment_date', 'desc')
            ->get();

        $paymentMethods = \App\Models\Payment\PaymentMethod::where('status', true)->get();

        return Inertia::render('Educational/Student/Payment/Show', [
            'payment' => $payment,
            'history' => $history,
            'paymentMethods' => $paymentMethods
        ]);
    }

    public function verify(Request $request, $id)
    {
        $validated = $request->validate([
            'verify_status' => 'required|string|in:pending,verified,rejected',
        ]);

        $payment = StudentPayment::findOrFail($id);
        $payment->update([
            'verify_status' => $validated['verify_status'],
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        return response()->json(['success' => true, 'message' => 'បានធ្វើបច្ចុប្បន្នភាពស្ថានភាពរួចរាល់']);
    }


    public function destroy($id)
    {
        $payment = StudentPayment::findOrFail($id);
        $payment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Payment deleted successfully.',
        ]);
    }

 

    public function report(Request $request)
    {
        // Subquery: get latest payment ID for each student_enrollment_id
        $latestIds = StudentPayment::select(DB::raw('MAX(id) as id')) ->groupBy('student_enrollment_id');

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





    public function invoicePdf(Request $request)
    {
        // Case 1 — Multi Invoice (by register_id)
        if ($request->filled('student_enrollment_id')) {

            $payments = StudentPayment::with([
                'student.userInformation',
                'enrollment.curriculum.academicYear',
                'enrollment.curriculum.majorDegreeLevel.major',
                'enrollment.curriculum.majorDegreeLevel.degreeLevel',
                'enrollment.curriculum.generation',
                'enrollment.curriculum.studyShift',
            ])
                ->where('student_enrollment_id', $request->student_enrollment_id)
                ->orderBy('payment_date', 'asc')->get();

            $student = $payments->first()->student ?? null;

            $html = view('Educational.invoice.invoice-multi-pdf', compact('payments', 'student'))->render();
        }


        // Case 2 — Single Invoice
        elseif ($request->filled('student_payment_id')) {
            $payment = StudentPayment::with([
                'student.userInformation',
                'enrollment.curriculum.academicYear',
                'enrollment.curriculum.majorDegreeLevel.major',
                'enrollment.curriculum.majorDegreeLevel.degreeLevel',
                'enrollment.curriculum.generation', // ទាញយកជំនាន់
                'enrollment.curriculum.studyShift',      // ទាញយកវេនសិក្សា
                'paymentMethod'          // ទាញយកឈ្មោះវិធីសាស្ត្របង់ប្រាក់ (ABA, Cash...)
            ])->findOrFail($request->student_payment_id);

            
            $html = view('Educational.invoice.invoice-single-pdf', compact('payment'))->render();
        } else {
            abort(400, 'សូមផ្ដល់ student_enrollment_id ឬ student_payment_id');
        }


        $width = 80; // ទទឹង 80mm
        $minHeight = 150; // កម្ពស់អប្បបរមា (សម្រាប់ Header/Footer)
        $rowHeight = 15;  // កម្ពស់ប៉ាន់ស្មានក្នុងមួយជួរ (គិតជា mm)

        // ២. រាប់ចំនួនទិន្នន័យ (Invoice Items)
        // ឧទាហរណ៍៖ ប្រសិនបើមានការបង់ប្រាក់ច្រើន
        $itemCount = isset($payments) ? count($payments) : 1;
        // បើមាន table row ផ្សេងទៀត អាចបូកបន្ថែមនៅទីនេះ

        // ៣. គណនាកម្ពស់សរុប
        $calculatedHeight = $minHeight + ($itemCount * $rowHeight);
        // 'format' => [$width, $calculatedHeight], // ប្រើកម្ពស់ដែលបានគណនា
        // ហាមបំបែក Page
        // $mpdf->SetAutoPageBreak(false);
        // Create PDF
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            // 'orientation' => 'L',

            // 'format' => [80, 500],	//Custom (Long Strip)	Thermal Receipts, POS Systems
            'margin_top' => 30,
            'margin_bottom' => 20,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'useGraphs' => true,
            'fontdata' => [
                'battambang' => [
                    'R' => 'KhmerOSbattambang.ttf',
                    'useOTL' => 0xFF,
                ],
                'muol' => [
                    'R' => 'KHMMOOL.TTF',
                    'useOTL' => 0xFF,
                ],

                'tacteng' => [
                    'R' => 'TACTENG.TTF',
                ],

            ],
        ]);

        $mpdf->SetAutoPageBreak(false);
        $mpdf->dpi = 300;


        // HEADER                   <img src="' . public_path('logo.jpg') . '" width="50" >

        $header = '
        <table width="100%" style="border-collapse: collapse;">
            <tr>
                <td style="width:50%; text-align:left;">
                </td>
                <td style="width:50%; text-align:right; font-family:muol;">
                    សាកលវិទ្យាល័យជាតិមានជ័យ<br>
                    <span style="font-size:12px;">INVOICE</span>
                </td>
            </tr>
        </table>
    ';
        $mpdf->SetHTMLHeader($header);


        $footer = '
<div style="width:100%;">

    <!-- Blue line -->
    <hr style="border:0; border-top:1px solid #2A7BD4; margin:0; padding:0;">

    <table width="100%" style="border-collapse:collapse; margin-top:3px;">
        <tr>

            <!-- Footer Text -->
            <td style="text-align:left; font-size:10px; color:#0B3D91; font-family:battambang;">
                សាកលវិទ្យាល័យជាតិមានជ័យ  
                <br>
                ទូរស័ព្ទ ៖ (០១១) ២៣៤​ ៥៦៧ / (០១៥) ៩៨៧​ ៦៥៤  
                <br>
                អ៊ីម៉ែល ៖ info@num.edu.kh
            </td>

            <!-- QR Code (Right side) -->
            <td style="text-align:right;">
                <qrcode 
                    code="' . url('/verify/invoice/' ) . '" 
                    size="1.2" 
                    error="M"
                />
            </td>

        </tr>
    </table>

</div>
';

        $mpdf->SetHTMLFooter($footer);



        // Render HTML
        $mpdf->WriteHTML($html);

        return $mpdf->Output('invoice.pdf', 'I');
    }



    public function studentFullHistoryPdf(Request $request)
    {
        // ឆែករក student_id ជាលក្ខខណ្ឌចម្បង
        if (!$request->filled('student_id')) {
            abort(400, 'សូមផ្ដល់ student_id ដើម្បីទាញយកប្រវត្តិបង់ប្រាក់');
        }

        // ទាញយកទិន្នន័យបង់ប្រាក់ទាំងអស់របស់សិស្សម្នាក់ (គ្រប់ការចុះឈ្មោះ និងគ្រប់ឆ្នាំសិក្សា)
        $payments = StudentPayment::with([
            'student.userInformation',
            'enrollment.curriculum.majorDegreeLevel.major',
            'enrollment.curriculum.majorDegreeLevel.degreeLevel',
            'enrollment.curriculum.academicYear',
            'enrollment.curriculum.generation',
            'enrollment.curriculum.studyShift',
            'paymentMethod'
        ])
            ->where('student_id', $request->student_id)
            ->orderBy('payment_date', 'desc') // បង្ហាញការបង់ប្រាក់ថ្មីៗនៅខាងលើ
            ->get();

        if ($payments->isEmpty()) {
            abort(404, 'មិនមានប្រវត្តិបង់ប្រាក់សម្រាប់សិស្សនេះឡើយ');
        }

        $student = $payments->first()->student;

        // រៀបចំ HTML View (ប្រើប្រាស់ Template សម្រាប់ប្រវត្តិសរុប)
        $html = view('Educational.invoice.student-full-history-pdf', compact('payments', 'student'))->render();

        // បង្កើត mPDF Object
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_top' => 35,
            'margin_bottom' => 20,
            'default_font' => 'battambang',
            'margin_top' => 30,
            'margin_bottom' => 20,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'fontDir' => [public_path('fonts')],
            'useGraphs' => true,
            'fontdata' => [
                'battambang' => [
                    'R' => 'KhmerOSbattambang.ttf',
                    'useOTL' => 0xFF,
                ],
                'muol' => [
                    'R' => 'KHMMOOL.TTF',
                    'useOTL' => 0xFF,
                ],

                'tacteng' => [
                    'R' => 'TACTENG.TTF',
                ],

            ],
        ]);

        // កំណត់ Header & Footer ដូចមុន...
        $mpdf->SetHTMLHeader('...');
        $mpdf->SetHTMLFooter('...');

        $mpdf->WriteHTML($html);
        return $mpdf->Output('History_' . $student->code . '.pdf', 'I');
    }
}
