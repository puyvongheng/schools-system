<?php

namespace App\Http\Controllers\Educational\Student\Payment;

use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB};
use App\Models\Educational\Student\{StudentPayment, StudentEnrollment};
use App\Models\Educational\Structure\Major;
use Carbon\Carbon;
use Inertia\Inertia;
use App\Services\PdfService;

class StudentPaymentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:finance.payments.view', only: ['index', 'show', 'pdf', 'excle', 'csv']),
            new Middleware('permission:finance.payments.edit', only: ['store', 'update', 'updatePayment', 'verify']),
            new Middleware('permission:finance.payments.delete', only: ['destroy']),
        ];
    }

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

            $activities = \Spatie\Activitylog\Models\Activity::where('log_name', 'payment')
            ->with('causer')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn($a) => [
                'id' => $a->id,
                'description' => $a->description,
                'event' => $a->event,
                'causer_name' => $a->causer?->name ?? $a->causer?->email ?? 'System',
                'properties' => $a->properties,
                'created_at' => $a->created_at?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Educational/Student/Payment/Index', [
            'payments' => $payments,
            'summary' => $summary,
            'filters' => $request->all(),
            'activities' => $activities,
            'options' => [
                'majors' => \App\Models\Educational\Structure\Major::select('id', 'name')->get(),
                'degreeLevels' => \App\Models\Educational\Structure\DegreeLevel::select('id', 'name')->get(),
                'paymentMethods' => \App\Models\Payment\PaymentMethod::select('id', 'name', 'icon')->get(),
            ]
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

        $history = StudentPayment::where('student_registration_id', $payment->student_registration_id)
            ->where('id', '!=', $payment->id)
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

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'student_enrollment_id' => 'required|exists:student_enrollments,id',
            'amount_due' => 'required|numeric|min:0',
            'amount_paid' => 'required|numeric|min:0',
            'payment_status' => 'required|string',
            'payment_method_id' => 'nullable|integer|exists:payment_methods,id',
            'transaction_ref' => 'nullable|string',
            'payment_date' => 'nullable|date',
        ]);

        $validated['balance'] = $validated['amount_due'] - $validated['amount_paid'];
        $validated['created_by'] = Auth::id();
        $validated['payment_date'] = $validated['payment_date'] ?? now();

        $payment = StudentPayment::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Payment created successfully.',
            'data' => $payment,
        ]);
    }

    public function update(Request $request, $id)
    {
        $payment = StudentPayment::findOrFail($id);

        $validated = $request->validate([
            'amount_due' => 'nullable|numeric|min:0',
            'amount_paid' => 'nullable|numeric|min:0',
            'payment_status' => 'nullable|string',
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
            if ($payment->receipt_image) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($payment->receipt_image);
            }
            $validated['receipt_image'] = $request->file('receipt_image')->store('payments/receipts', 'public');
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

    public function updatePayment(Request $request, $id)
    {
        $validated = $request->validate([
            'payment_method_id' => 'nullable|integer|exists:payment_methods,id',
            'transaction_ref' => 'nullable|string',
            'remarks' => 'nullable|string',
            'verify_status' => 'nullable|string|in:pending,verified,rejected',
            'receipt_image' => 'nullable|image|max:2048'
        ]);

        try {
            $payment = StudentPayment::findOrFail($id);
            $data = array_filter($validated, fn($v) => !is_null($v));

            if ($request->hasFile('receipt_image')) {
                $data['receipt_image'] = $request->file('receipt_image')->store('payments/receipts', 'public');
            }

            if (isset($data['verify_status'])) {
                $data['verified_by'] = auth()->id();
                $data['verified_at'] = now();
            }

            $payment->update($data);

            return response()->json(['success' => true, 'message' => 'បានធ្វើបច្ចុប្បន្នភាពជោគជ័យ']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function pdf(Request $request)
    {
        $data = $this->prepareExportData($request);
        $html = view('Educational.pdf.payments', $data)->render();

        $mpdf = PdfService::createMpdf(['format' => 'A4-L']);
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
                    $p->enrollment->curriculum->majorDegreeLevel->major->name ?? '-',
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

    private function calculateSummary(Request $request)
    {
        $latestIds = StudentPayment::select(DB::raw('MAX(id)'))->groupBy('student_enrollment_id');
        $query = StudentPayment::filter($request->all())->whereIn('student_payments.id', $latestIds);

        return [
            'total_due' => (float) $query->sum('amount_due'),
            'total_paid' => (float) $query->sum('amount_paid'),
            'total_balance' => (float) $query->sum('balance'),
            'status_breakdown' => (clone $query)->select('payment_status', DB::raw('count(*) as count'), DB::raw('sum(amount_paid) as total'))->groupBy('payment_status')->get(),
            'method_breakdown' => (clone $query)->select('payment_method_id', DB::raw('count(*) as count'), DB::raw('sum(amount_paid) as total'))->with('paymentMethod')->groupBy('payment_method_id')->get(),
        ];
    }

    private function prepareExportData(Request $request)
    {
        $latestIds = StudentPayment::select(DB::raw('MAX(id)'))->groupBy('student_enrollment_id');
        $payments = StudentPayment::filter($request->all())
            ->with(['student.userInformation', 'enrollment.curriculum.majorDegreeLevel.major'])
            ->whereIn('id', $latestIds)
            ->latest()->get();

        return [
            'payments' => $payments,
            'summary' => $this->calculateSummary($request),
            'filters' => $request->all(),
            'exportedBy' => auth()->user()->name ?? auth()->user()->email,
            'date' => now()->format('d/m/Y'),
        ];
    }
}
