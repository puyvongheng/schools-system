<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Educational\{StudentPayment, StudentRegister};
use Carbon\Carbon;
use Illuminate\Support\Facades\{Auth,DB};
use Inertia\Inertia; 

use Illuminate\Support\Facades\Schema;

//  this conteroller for page playment log

class StudentPaymentController extends Controller
{
   
    public function index(Request $request)
    {
        $baseQuery = StudentPayment::query();
        $latestPayments = $baseQuery->select(DB::raw('MAX(id) as id'))->groupBy('student_register_id');
        $query = StudentPayment::with([
            'student:id,code',
            'major:id,name',
            'academicYear:id,name',
            'paymentMethod:id,name,icon',
            'register'
        ])->whereIn('id', $latestPayments);

        if ($request->filled('search')) {
            $query->whereHas('student', function ($q) use ($request) {
                $q->where('code', 'like', '%' . $request->search . '%')
                    ->orWhereHas('userInformation', function ($u) use ($request) {
                        $u->where('first_name', 'like', '%' . $request->search . '%')
                            ->orWhere('last_name', 'like', '%' . $request->search . '%');
                    });
            });
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('verify_status')) {
            $query->where('verify_status', $request->verify_status);
        }

        if ($request->filled('due_status')) {
            if ($request->due_status == 'overdue') {
                $query->where('balance', '>', 0)->where('date_due', '<', now());
            } elseif ($request->due_status == 'due_soon') {
                $query->where('balance', '>', 0)->whereBetween('date_due', [now(), now()->addDays(7)]);
            }
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('payment_date', [
                Carbon::parse($request->from_date)->startOfDay(),
                Carbon::parse($request->to_date)->endOfDay()
            ]);
        }


        $allowedSorts = [
            'id' => 'student_payments.id',
            'payment_date' => 'student_payments.payment_date',
            'amount_due' => 'student_payments.amount_due',
            'amount_paid' => 'student_payments.amount_paid',
            'balance' => 'student_payments.balance',
            'payment_status' => 'student_payments.payment_status',
        ];

        // --- Sorting ---
        $sortField = $request->input('sort_field', 'payment_date');
        $sortOrder = $request->input('sort_order', 'desc') === 'ascend' ? 'asc' : 'desc';

        if (isset($allowedSorts[$sortField])) {
            $query->orderBy($allowedSorts[$sortField], $sortOrder);
        } else {
            $query->orderBy('student_payments.payment_date', 'desc');
        }

        $query->orderBy($sortField, $sortOrder);

        $perPage = $request->input('per_page', 20);
        $payments = $query->paginate($perPage)->withQueryString();

        $summaryQuery = clone $query;
        $summaryQuery->getQuery()->orders = null;
        $summaryQuery->getQuery()->limit = null;
        $summaryQuery->getQuery()->offset = null;

        $summary = [
            'total_due' => $query->sum('amount_due'), // Or use $summaryQuery if you want total of ALL pages
            'total_paid' => $query->sum('amount_paid'),
            'total_balance' => $query->sum('balance'),
        ];

        // 🔴 CHANGE: Use Inertia::render instead of response()->json
        return Inertia::render('Educational/Student/Payment/Index', [
            'payments' => $payments,
            'summary' => $summary,
            'filters' => $request->only(['search', 'payment_status', 'verify_status', 'due_status', 'from_date', 'to_date', 'sort_field', 'sort_order']),
        ]);
    }



    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'major_id' => 'required|exists:majors,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'major_pricing_id' => 'nullable|exists:major_pricings,id',
            'student_enrollment_id' => 'nullable|exists:student_enrollments,id',
            'student_register_id' => 'nullable|exists:student_registers,id',
            'amount_due' => 'required|numeric|min:0',
            'amount_paid' => 'required|numeric|min:0',
            'payment_status' => 'required|string',
            'payment_method' => 'nullable|string',
            'transaction_ref' => 'nullable|string',
            'payment_date' => 'nullable|date',
        ]);

        $validated['balance'] = $validated['amount_due'] - $validated['amount_paid'];
        $validated['created_by'] = Auth::id();
        $validated['payment_date'] = $validated['payment_date'] ?? now();
        $payment = StudentPayment::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Student payment recorded successfully.',
            'data' => $payment->load(['student', 'major', 'academicYear']),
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
            'transaction_ref' => 'nullable|string',
            'payment_date' => 'nullable|date',
        ]);

        if (isset($validated['amount_due']) && isset($validated['amount_paid'])) {
            $validated['balance'] = $validated['amount_due'] - $validated['amount_paid'];
        }

        $payment->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Payment updated successfully.',
            'data' => $payment->load(['student', 'major', 'academicYear']),
        ]);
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
        // Subquery: get latest payment ID for each student_register_id
        $latestIds = StudentPayment::select(DB::raw('MAX(id) as id')) ->groupBy('student_register_id');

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





    public function idCard(Request $request)
    {
        if ($request->filled('student_register_id')) {
            $register = StudentRegister::with([
                'student.userInformation', // ព័ត៌មានសិស្ស
                'majorPricing.majorDegreeLevel.major.department.faculty', // ជំនាញ
                'majorPricing.academicYear', // ឆ្នាំសិក្សា
            ])->findOrFail($request->student_register_id);

            $student = $register->student; // សិស្ស
            return view('id-card', compact('student', 'register'));
        }

        abort(400, 'សូមផ្ដល់ student_register_id');
    }




    public function invoicePdf(Request $request)
    {
        // Case 1 — Multi Invoice (by register_id)
        if ($request->filled('student_register_id')) {

            $payments = StudentPayment::with([
                'student.userInformation',
                'register.majorPricing.academicYear',
                'register.majorPricing.majorDegreeLevel.major',
            ])
                ->where('student_register_id', $request->student_register_id)
                ->orderBy('payment_date', 'asc')->get();

            $student = $payments->first()->student ?? null;

            $html = view('Educational.invoice.invoice-multi-pdf', compact('payments', 'student'))->render();
        }


        // Case 2 — Single Invoice
        elseif ($request->filled('student_payment_id')) {
            $payment = StudentPayment::with([
                'student.userInformation',
                'register.majorPricing.academicYear',
                'register.majorPricing.majorDegreeLevel.major',
                'enrollment.generation', // ទាញយកជំនាន់
                'enrollment.shift',      // ទាញយកវេនសិក្សា
                'paymentMethod'          // ទាញយកឈ្មោះវិធីសាស្ត្របង់ប្រាក់ (ABA, Cash...)
            ])->findOrFail($request->student_payment_id);

            
            $html = view('Educational.invoice.invoice-single-pdf', compact('payment'))->render();
        } else {
            abort(400, 'សូមផ្ដល់ student_register_id ឬ student_payment_id');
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
            'register.majorPricing.majorDegreeLevel.major',
            'enrollment.academicYear',
            'enrollment.generation',
            'enrollment.shift',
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
