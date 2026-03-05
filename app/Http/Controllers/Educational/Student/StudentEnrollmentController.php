<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use App\Models\Educational\{
    StudentRegister,
    StudentPayment,
    Student,
    StudentEnrollment,
    AcademicYear,
};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Services\Notification\{NotificationService, TelegramFluent};
use App\Jobs\{SendTelegramNotification,SendNotification};


class StudentEnrollmentController extends Controller
{


    public function enroll(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'curriculum_id' => 'required|exists:curriculums,id',
            'shift_id' => 'nullable|exists:study_shifts,id',
        ]);

        try {
            $enrollment = StudentEnrollment::enrollWithPayment(array_merge($request->all(), ['amount_due' => 0]));
            
            return response()->json([
                'message' => '✅ ចុះឈ្មោះសិក្សាបានជោគជ័យ!',
                'data' => $enrollment
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }



    public function enrollWithPayment(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'curriculum_id' => 'required|exists:curriculums,id',
            'shift_id' => 'nullable|exists:study_shifts,id',
            // 💵 Payment Info
            'amount_due' => 'required|numeric|min:0',
            'amount_paid' => 'required|numeric|min:0',
            'payment_method_id' => 'nullable|exists:payment_methods,id',
            'payment_method' => 'nullable',
        ]);

        try {
            // Business logic moved to Fat Model
            $enrollment = StudentEnrollment::enrollWithPayment($request->all());

  // If PHP 8.0+
SendTelegramNotification::dispatch(
    TelegramFluent::make()
        ->chat('7797068349')
        ->title("ចុះឈ្មោះសិក្សា ")
        ->message(
            "កូដសិស្ស: " . (isset($enrollment->student->code) ? $enrollment->student->code : '......') . "\n" .
            "សិស្ស: " . (isset($enrollment->student->userInformation->full_name) ? $enrollment->student->userInformation->full_name : '......') . "\n" .
            "កំរិតសិក្សា: " . (isset($enrollment->curriculum->majorDegreeLevel->degreeLevel->name) ? $enrollment->curriculum->majorDegreeLevel->degreeLevel->name : '......') . "\n" .
            "ជំនាញ: " . (isset($enrollment->curriculum->majorDegreeLevel->major->name) ? $enrollment->curriculum->majorDegreeLevel->major->name : '......') . "\n" .
            "ឆ្នាំសិក្សា: " . (isset($enrollment->curriculum->academicYear->name) ? $enrollment->curriculum->academicYear->name : '......') . "\n" .
            "ឆមាស: " . (isset($enrollment->curriculum->semester->name) ? $enrollment->curriculum->semester->name : '......') . "\n" .
            "ឆ្នាំ: " . (isset($enrollment->curriculum->year_level) ? $enrollment->curriculum->year_level : '......') . "\n" .
            "ជាន់: " . (isset($enrollment->curriculum->studyShift->name) ? $enrollment->curriculum->studyShift->name : '......') . "\n" .
            "ជំនាន់: " . (isset($enrollment->curriculum->generation->name) ? $enrollment->curriculum->generation->name : '......') . "\n" .
            " កាលបរិច្ឆេទ: " . now()->format('Y-m-d H:i')
        )
        ->footer('ចុះឈ្មោះសិក្សា')
);

            return response()->json([
                'success' => true,
                'message' => '✅ ចុះឈ្មោះសិក្សាបានជោគជ័យ!',
                'data' => [
                    'academic_year' => $enrollment->curriculum->academicYear->name ?? 'N/A',
                    'shift' => $enrollment->curriculum->studyShift->name ?? 'N/A',
                    'generation' => $enrollment->generation ? $enrollment->generation->name : 'N/A',
                    'major' => $enrollment->curriculum->majorDegreeLevel->major->name ?? 'N/A',
                    'degree' => $enrollment->curriculum->majorDegreeLevel->degreeLevel->name ?? 'N/A',
                    'year_level' => $enrollment->curriculum->year_level ?? 'N/A',
                    'payment_status' => $request->amount_due <= $request->amount_paid ? 'paid' : 'partial',
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => $e->getMessage()
            ], 400);
        }
    }




    public function history($studentId)
    {
        try {
            $student = Student::with([
                'enrollments' => function ($q) {
                    $q->with([
                        'curriculum.majorDegreeLevel.degreeLevel:id,name',
                        'curriculum.majorDegreeLevel.major:id,name',
                        'curriculum.studyShift:id,name',
                        'curriculum.academicYear:id,name',
                        'curriculum.generation:id,generations as name',
                        'registers' => function ($r) {
                            $r->with([
                                'payments' => function ($p) {
                                    $p->orderBy('payment_date', 'desc')->with('paymentMethod:id,name');
                                }
                            ]);
                        },
                    ]);
                },


                // 🧩 ការចុះវគ្គសិក្សាដែលមិនជាប់នឹង enrollment (short course)
                'registers' => function ($q) {
                    $q->whereNull('student_enrollment_id')
                        ->with([

                            'subject',
                            'payments' => function ($p) {
                                $p->orderBy('payment_date', 'desc')
                                    ->select([
                                        'id',
                                        'student_register_id',
                                        'amount_paid',
                                        'balance',
                                        'payment_status',
                                        'payment_date'
                                ])->with('paymentMethod');
                            }
                        ]);
                },

            ])->findOrFail($studentId);
            return response()->json([
                'success' => true,
                'student' => $student
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'មានបញ្ហាក្នុងការទាញប្រវត្តិសិស្ស',
                'error' => $e->getMessage()
            ], 500);
        }
    }



    public function pay(Request $request)
    {
        $request->validate([
            'student_register_id' => 'required|exists:student_registers,id',
            'amount_paid' => 'required|numeric|min:0.01',
            'payment_method' => 'nullable|string|max:50',
            'receipt_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048', // 🖼️ រូបវិក្កយបត្រ
        ]);

        try {
            $payment = StudentPayment::processPayment($request->all(), $request->file('receipt_image'));
            $student = $payment->student;
            $balance = $payment->balance;
            $status = $payment->payment_status;

            SendTelegramNotification::dispatch(
                TelegramFluent::make()
                    ->chat('7797068349')
                    ->title("បង់ប្រាក់ថ្មី {$payment->transaction_ref}")
                    ->message("សិស្ស: {$student->userInformation->full_name}\n" .
                        "🆔 កូដសិស្ស: {$student->code}\n" .
                        "💵 ប្រាក់បានបង់: " . number_format($payment->amount_paid, 2) . " $\n" .
                        "📅 កាលបរិច្ឆេទ: " . now()->format('Y-m-d H:i'))
                    ->footer('បង់ប្រាក់ថ្មី')
            );

            SendNotification::dispatch(
                NotificationService::toAdmins()
                    ->title("💰 វិក្កយបត្របង់ប្រាក់ថ្មី {$payment->transaction_ref}")
                    ->subtitle("👤 {$student->userInformation->full_name}")
                    ->icon("💳")
                    ->tags(["payment", "invoice", "student"])
                    ->category("student_payment")
                    ->priority(1)
                    ->meta([
                        "student_id"   => $student->id,
                        "payment_id"   => $payment->id,
                        "amount_paid"  => $payment->amount_paid,
                        "paid_at"      => now()->format("Y-m-d H:i"),
                    ])
                    ->message(
                        "សិស្ស {$student->userInformation->full_name} បានបង់ប្រាក់ចំនួន " .
                            number_format($payment->amount_paid, 2) . " $"
                    )
                    ->actions([
                        [
                            "label" => "👁 មើលវិក្កយបត្រ",
                            "action" => "open_url",
                            "type" => "primary",
                            "url" => url('student-payments/show/' . $payment->id),
                        ],
                    ])
                    ->warning("រងចាំការពិនិត្យ")
            );

            return response()->json([
                'success' => true,
                'message' => $status === 'paid'
                    ? '✅ បង់ប្រាក់គ្រប់ចំនួនរួចរាល់'
                    : '💰 បង់ប្រាក់ជោគជ័យ (នៅសល់ ' . number_format(max($balance, 0), 2) . '$)  ',
                'data' => [
                    'payment' => $payment,
                    'total_paid' => StudentPayment::where('student_register_id', $payment->student_register_id)->sum('amount_paid'),
                    'balance' => max($balance, 0),
                    'status' => $status,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'មានបញ្ហាក្នុងការបង់ប្រាក់ ❌',
                'error' => $e->getMessage()
            ], 500);
        }
    }



    public function updateVerifyStatus(Request $request, $id)
    {
        $request->validate([
            'verify_status' => 'required|in:pending,verified,rejected',
        ]);

        $payment = \App\Models\Educational\StudentPayment::find($id);

        if (!$payment) {
            return response()->json(['success' => false, 'message' => 'រកមិនឃើញទិន្នន័យការបង់ប្រាក់'], 404);
        }

        $payment->verify_status = $request->verify_status;
        $payment->verified_by = auth()->id();
        $payment->verified_at = now();
        $payment->save();

        return response()->json([
            'success' => true,
            'message' => 'បានធ្វើបច្ចុប្បន្នភាពស្ថានភាពជោគជ័យ ✅',
            'data' => $payment
        ]);
    }



    public function destroy_pay($id)
    {
        try {
            StudentPayment::destroyPayment($id);

            return response()->json([
                'success' => true,
                'message' => 'បានលុបការបង់ប្រាក់ជោគជ័យ 🗑️'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'មានបញ្ហាក្នុងការលុបការបង់ប្រាក់ ❌',
                'error' => $e->getMessage(),
            ], 500);
        }
    }




    public function deleteEnrollment($enrollmentId)
    {
        try {
            StudentEnrollment::deleteEnrollment($enrollmentId);

            return response()->json([
                'success' => true,
                'message' => 'លុបការចុះឈ្មោះសិក្សាបានជោគជ័យ ✅'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'មានបញ្ហាក្នុងការលុបការចុះឈ្មោះសិក្សា ❌',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    
    public function updateStatus(Request $request, $enrollmentId)
    {
        $request->validate([
            'status' => 'required|in:pending,registered,active,graduated,dropped,transferred,suspended',
        ]);

        $enrollment = StudentEnrollment::findOrFail($enrollmentId);
        $enrollment->status = $request->status;
        $enrollment->save();
        return redirect()->back()->with('success', 'ប្តូរស្ថានភាពបានជោគជ័យ ✅');
    }
}
