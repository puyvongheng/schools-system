<?php

namespace App\Http\Controllers\Educational\Student;

use App\Http\Controllers\Controller;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Student\{
    Student,
    StudentEnrollment,
    StudentPayment,
    StudentRegistration,
};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Services\Notification\{NotificationService, TelegramFluent};
use App\Jobs\{SendTelegramNotification, SendNotification};


class StudentEnrollmentController extends Controller
{


    public function enroll(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'curriculum_id' => 'required|exists:curriculums,id',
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

            'amount_due' => 'required|numeric|min:0',
            'amount_paid' => 'required|numeric|min:0',
            'payment_method_id' => 'nullable|exists:payment_methods,id',
            'payment_method' => 'nullable',
        ]);

        try {
            // Business logic moved to Fat Model
            $enrollment = StudentEnrollment::enrollWithPayment($request->all());

            // If there's an initial payment, record it
            if ($request->amount_paid > 0) {
                \App\Models\Educational\Student\StudentPayment::create([
                    'student_id' => $enrollment->student_id,
                    'student_enrollment_id' => $enrollment->id,
                    'amount_due' => $enrollment->final_fee,
                    'amount_paid' => $request->amount_paid,
                    'balance' => max(0, $enrollment->final_fee - $request->amount_paid),
                    'payment_status' => $request->amount_due <= $request->amount_paid ? 'paid' : 'partial',
                    'payment_method' => $request->payment_method ?? 'Cash',
                    'payment_method_id' => $request->payment_method_id ?? null,
                    'transaction_ref' => 'PAY-' . strtoupper(uniqid()),
                    'payment_date' => now(),
                    'created_by' => auth()->id(),
                    'verify_status' => 'verified', // Auto-verify initial payment if admin did it? Or pending? Let's go pending to be safe.
                ]);
            }

            // Send Telegram Notification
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




    public function showRegistration($id)
    {
        $registration = StudentRegistration::with([
            'academicYear',
            'majorDegreeLevel.major',
            'payments' => function ($q) {
                $q->where('verify_status', 'verified');
            }
        ])->findOrFail($id);

        $totalPaid = $registration->payments->sum('amount_paid');

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $registration->id,
                'total_due' => $registration->final_fee,
                'total_paid' => $totalPaid,
                'remaining_balance' => max(0, $registration->final_fee - $totalPaid),
                'student_id' => $registration->student_id,
                'remarks' => $registration->remarks,
            ]
        ]);
    }

    public function deleteRegistration($id)
    {
        $registration = StudentRegistration::findOrFail($id);

        // Prevent deletion if has payments or enrollments
        if ($registration->payments()->count() > 0 || $registration->enrollments()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'មិនអាចលុបបានទេ ព្រោះមានទិន្នន័យបង់ប្រាក់ ឬការចុះឈ្មោះថ្នាក់រៀនរួចហើយ ❌'
            ], 400);
        }

        $registration->delete();

        return response()->json([
            'success' => true,
            'message' => 'បានលុបការចុះឈ្មោះប្រចាំឆ្នាំជោគជ័យ ✅'
        ]);
    }

    public function history($studentId)
    {
        try {
            $student = Student::with([
                'userInformation',
                'registrations' => function ($q) {
                    $q->with([
                        'academicYear',
                        'majorDegreeLevel.major',
                        'payments' => function ($pq) {
                            $pq->whereIn('verify_status', ['verified', 'pending']);
                        }
                    ]);
                },
                'enrollments' => function ($q) {
                    $q->with([
                        'curriculum.majorDegreeLevel.degreeLevel:id,name',
                        'curriculum.majorDegreeLevel.major:id,name',
                        'curriculum.studyShift:id,name',
                        'curriculum.academicYear:id,name',
                        'curriculum.generation:id,name,generations',
                        'registration',
                        'payments'
                    ]);
                },
                'activeScholarship.scholarship'
            ])->findOrFail($studentId);

            // 🛠️ Auto-Link old records to registrations (Sync Logic)
            foreach ($student->registrations as $reg) {
                // Link old enrollments
                StudentEnrollment::where('student_id', $student->id)
                    ->where('academic_year_id', $reg->academic_year_id)
                    ->whereNull('student_registration_id')
                    ->update(['student_registration_id' => $reg->id]);

                // Link old payments
                StudentPayment::where('student_id', $student->id)
                    ->whereNull('student_registration_id')
                    ->whereHas('enrollment', function ($q) use ($reg) {
                        $q->where('student_registration_id', $reg->id);
                    })
                    ->update(['student_registration_id' => $reg->id]);
            }

            // Reload after sync
            $student->load(['registrations.payments', 'enrollments']);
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
            'student_id' => 'nullable|exists:students,id',
            'student_registration_id' => 'nullable|exists:student_registrations,id',
            'student_enrollment_id' => 'nullable|exists:student_enrollments,id',
            'amount_paid' => 'required|numeric|min:0.01',
            'payment_method' => 'nullable|string|max:50',
            'payment_method_id' => 'nullable',
            'receipt_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        try {
            // If paying for a Registration (Annual)
            if ($request->student_registration_id) {
                $registration = StudentRegistration::findOrFail($request->student_registration_id);
                $student = Student::findOrFail($registration->student_id);

                $payment = StudentPayment::create([
                    'student_id' => $student->id,
                    'student_registration_id' => $registration->id,
                    'amount_due' => $registration->final_fee,
                    'amount_paid' => $request->amount_paid,
                    'balance' => max(0, $registration->final_fee - ($registration->payments()->sum('amount_paid') + $request->amount_paid)),
                    'payment_status' => 'partial', // Will be verified by admin
                    'payment_method' => $request->payment_method,
                    'payment_method_id' => $request->payment_method_id,
                    'remarks' => $request->remarks,
                    'transaction_ref' => 'PAY-' . strtoupper(uniqid()),
                    'payment_date' => now(),
                    'created_by' => auth()->id(),
                ]);

                if ($request->hasFile('receipt_image')) {
                    $payment->receipt_image = $request->file('receipt_image')->store('receipts', 'public');
                    $payment->save();
                }

                return response()->json([
                    'success' => true,
                    'message' => '💰 បង់ប្រាក់ជោគជ័យ រងចាំការត្រួតពិនិត្យ',
                    'data' => $payment
                ]);
            }

            // Normal Enrollment Payment
            $payment = StudentPayment::processPayment($request->all(), $request->file('receipt_image'));
            $student = $payment->student;
            $balance = $payment->balance;
            $status = $payment->payment_status;

            // dispatching logic...
            SendTelegramNotification::dispatch(
                TelegramFluent::make()
                    ->chat('7797068349')
                    ->title("បង់ប្រាក់ថ្មី {$payment->transaction_ref}")
                    ->message("សិស្ស: {$student->userInformation?->full_name}\n" .
                        "🆔 កូដសិស្ស: {$student->code}\n" .
                        "💵 ប្រាក់បានបង់: " . number_format($payment->amount_paid, 2) . " $\n" .
                        "📅 កាលបរិច្ឆេទ: " . now()->format('Y-m-d H:i'))
                    ->footer('បង់ប្រាក់ថ្មី')
            );

            return response()->json([
                'success' => true,
                'message' => $status === 'paid'
                    ? '✅ បង់ប្រាក់គ្រប់ចំនួនរួចរាល់'
                    : '💰 បង់ប្រាក់ជោគជ័យ (នៅសល់ ' . number_format(max($balance, 0), 2) . '$)  ',
                'data' => [
                    'payment' => $payment,
                    'total_paid' => StudentPayment::where('student_enrollment_id', $payment->student_enrollment_id)->sum('amount_paid'),
                    'balance' => max($balance, 0),
                    'status' => $status,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'មានបញ្ហាក្នុងការបង់ប្រាក់ ❌', 'error' => $e->getMessage()], 500);
        }
    }



    public function updateVerifyStatus(Request $request, $id)
    {
        $request->validate([
            'verify_status' => 'required|in:pending,verified,rejected',
        ]);

        $payment = \App\Models\Educational\Student\StudentPayment::find($id);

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

        return response()->json([
            'success' => true,
            'message' => 'បានប្តូរស្ថានភាពជោគជ័យ ✅',
            'data' => $enrollment
        ]);
    }

    public function updateRemarks(Request $request, $enrollmentId)
    {
        $request->validate([
            'remarks' => 'nullable|string',
        ]);

        $enrollment = StudentEnrollment::findOrFail($enrollmentId);
        $enrollment->remarks = $request->remarks;
        $enrollment->save();

        return response()->json([
            'success' => true,
            'message' => 'រួចរាល់ ✅'
        ]);
    }
}
