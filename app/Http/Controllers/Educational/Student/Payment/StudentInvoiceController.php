<?php

namespace App\Http\Controllers\Educational\Student\Payment;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Educational\Student\StudentPayment;
use App\Services\PdfService;

class StudentInvoiceController extends Controller
{
    public function invoicePdf(Request $request)
    {
        // Case 1 — Multi Invoice (by enrollment_id)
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
            $html = view('Educational.pdf.invoice.invoice-multi-pdf', compact('payments', 'student'))->render();
        }
        // Case 3 — Multi Invoice (by registration_id)
        elseif ($request->filled('student_registration_id')) {
            $payments = StudentPayment::with([
                'student.userInformation',
                'registration.academicYear',
                'registration.majorDegreeLevel.major',
                'registration.majorDegreeLevel.degreeLevel',
            ])
            ->where('student_registration_id', $request->student_registration_id)
            ->orderBy('payment_date', 'asc')->get();

            $student = $payments->first()->student ?? null;
            $html = view('Educational.pdf.invoice.invoice-multi-pdf', compact('payments', 'student'))->render();
        }
        // Case 2 — Single Invoice
        elseif ($request->filled('student_payment_id')) {
            $payment = StudentPayment::with([
                'student.userInformation',
                'registration.academicYear',
                'registration.majorDegreeLevel.major',
                'registration.majorDegreeLevel.degreeLevel',
                'enrollment.curriculum.academicYear',
                'enrollment.curriculum.majorDegreeLevel.major',
                'enrollment.curriculum.majorDegreeLevel.degreeLevel',
                'enrollment.curriculum.generation', 
                'enrollment.curriculum.studyShift',      
                'paymentMethod'          
            ])->findOrFail($request->student_payment_id);
            
            $html = view('Educational.pdf.invoice.invoice-single-pdf', compact('payment'))->render();
        } else {
            abort(400, 'សូមផ្ដល់ student_enrollment_id ឬ student_payment_id');
        }

        $mpdf = PdfService::createMpdf([
            'format' => 'A4-L',
            'margin_top' => 30,
            'margin_bottom' => 20,
        ]);

        $mpdf->SetAutoPageBreak(false);
        $mpdf->dpi = 300;

        $header = '
        <table width="100%" style="border-collapse: collapse;">
            <tr>
                <td style="width:50%; text-align:left;"></td>
                <td style="width:50%; text-align:right; font-family:muol;">
                    សាកលវិទ្យាល័យជាតិមានជ័យ<br>
                    <span style="font-size:12px;">INVOICE</span>
                </td>
            </tr>
        </table>';
        $mpdf->SetHTMLHeader($header);

        $footer = '
        <div style="width:100%;">
            <hr style="border:0; border-top:1px solid #2A7BD4; margin:0; padding:0;">
            <table width="100%" style="border-collapse:collapse; margin-top:3px;">
                <tr>
                    <td style="text-align:left; font-size:10px; color:#0B3D91; font-family:battambang;">
                        សាកលវិទ្យាល័យជាតិមានជ័យ<br>
                        ទូរស័ព្ទ ៖ (០១១) ២៣៤​ ៥៦៧ / (០១៥) ៩៨៧​ ៦៥៤<br>
                        អ៊ីម៉ែល ៖ info@num.edu.kh
                    </td>
                    <td style="text-align:right;">
                        <qrcode code="' . url('/verify/invoice/') . '" size="1.2" error="M" />
                    </td>
                </tr>
            </table>
        </div>';
        $mpdf->SetHTMLFooter($footer);

        $mpdf->WriteHTML($html);
        return $mpdf->Output('invoice.pdf', 'I');
    }

    public function studentFullHistoryPdf(Request $request)
    {
        if (!$request->filled('student_id')) {
            abort(400, 'សូមផ្ដល់ student_id ដើម្បីទាញយកប្រវត្តិបង់ប្រាក់');
        }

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
        ->orderBy('payment_date', 'desc')
        ->get();

        if ($payments->isEmpty()) {
            abort(404, 'មិនមានប្រវត្តិបង់ប្រាក់សម្រាប់សិស្សនេះឡើយ');
        }

        $student = $payments->first()->student;
        $html = view('Educational.pdf.invoice.student-full-history-pdf', compact('payments', 'student'))->render();

        $mpdf = PdfService::createMpdf(['format' => 'A4', 'margin_top' => 30, 'margin_bottom' => 20]);
        $mpdf->WriteHTML($html);
        return $mpdf->Output('History_' . $student->code . '.pdf', 'I');
    }

    public function showInvoice(Request $request)
    {
        // Add logic for showing invoice view if needed, otherwise this is handled by Inertia or pdf export
    }
}
