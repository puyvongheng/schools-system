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
use App\Jobs\SendTelegramNotification;
use App\Jobs\SendNotification;




class StudentEnrollmentController extends Controller
{


    public function enroll(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'major_id' => 'nullable|exists:majors,id',
            'shift_id' => 'nullable|exists:study_shifts,id',
            'student_type' => 'in:normal,scholarship',
        ]);

        $enrollment = StudentEnrollment::create([
            'student_id' => $request->student_id,
            'academic_year_id' => $request->academic_year_id,
            'major_id' => $request->major_id,
            'shift_id' => $request->shift_id,
            'student_type' => $request->student_type ?? 'normal',
            'status' => 'registered',
        ]);

        return response()->json([
            'message' => '✅ ចុះឈ្មោះសិក្សាបានជោគជ័យ!',
            'data' => $enrollment
        ]);
    }



    public function enrollWithPayment(Request $request)
    {
        $request->validate([

            'student_id' => 'required|exists:students,id',
            'tuition_fee' => 'required|numeric|min:0',
            'academic_year_id' => 'required|exists:academic_years,id',
            'major_pricing_id' => 'required|exists:major_pricings,id',
            'major_degree_level_id' => 'required|exists:major_degree_levels,id',
            'major_id' => 'nullable|exists:majors,id',
            'shift_id' => 'required|exists:study_shifts,id',
            'status',
            // 💵 Payment Info
            'amount_due' => 'required|numeric|min:0',
            'amount_paid' => 'required|numeric|min:0',
            'payment_method_id' => 'nullable|exists:payment_methods,id',
            'payment_method' => 'nullable',
        ]);

        $lastEnrollment = StudentEnrollment::where('student_id', $request->student_id)->orderBy('year_level', 'desc') ->first();
        $nextYear = $lastEnrollment ? ($lastEnrollment->year_level + 1) : 1;
        $year_level = min(max($nextYear, 1), 4);

        if ($lastEnrollment && $lastEnrollment->year_level >= 4) {
            return response()->json([
                'success' => false,
                'message' => 'សិស្សមានការសិក្សា​រួចហើយឆ្នាំទី៤ មិនអាចបន្ថែមបានទៀតទេ'
            ], 400);
        }
        if ($lastEnrollment && $lastEnrollment->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => '❌ មិនអាចចុះឈ្មោះបន្តបានទេ ព្រោះការចុះឈ្មោះចុងក្រោយ មិនទាន់ Active'
            ], 400);
        }

        $generation_id = $lastEnrollment->generation_id ?? $request->generation_id;

        if (!$generation_id) {
            $latestGeneration = AcademicYear::latest('id')->first(); // assumes 'id' increments
            $generation_id = $latestGeneration?->id; // optional chaining avoids null crash
        }


        DB::beginTransaction();
        try {

            $enrollment = StudentEnrollment::create([
                'student_id' => $request->student_id,
                'academic_year_id' => $request->academic_year_id,
                'major_id' => $request->major_id,
                'major_pricing_id' => $request->major_pricing_id,
                'major_pricing_id' => $request->major_pricing_id,
                'major_degree_level_id' => $request->major_degree_level_id,
                'year_level'=> $year_level,
                'shift_id' => $request->shift_id,
                'generation_id' => $generation_id,
                'status' => 'registered',
            ]);

            if (!$enrollment || !$enrollment->id) {
                throw new \Exception("❌ Enrollment failed — cannot create StudentRegister.");
            }
            $register = StudentRegister::create([
                'student_id' => $request->student_id,
                'student_enrollment_id' => $enrollment->id,
                'major_pricing_id' => $request->major_pricing_id, // ✅ added major_pricing_id
                'tuition_fee' => $request->amount_due,
                'status' => 'pending',
            ]);

            if (!$register) {
                throw new \Exception("❌ Failed creating StudentRegister.");
            }
            // ❗ If enrollment creation failed → stop
            if (!$enrollment || !$enrollment->id) {
                throw new \Exception('❌ Enrollment failed. Cannot create register.');
            }



            // 3. បង្កើត Payment (ចំណុចដែលខ្ញុំបន្ថែម) ✅
            // if ($request->amount_paid > 0) {
            //     \App\Models\Educational\StudentPayment::create([
            //         'student_id' => $request->student_id,
            //         'student_enrollment_id' => $enrollment->id,
            //         'student_register_id' => $register->id,
            //         'amount' => $request->amount_paid,
            //         'payment_method_id' => $request->payment_method_id,
            //         'paid_date' => now(),
            //         'status' => 'paid',
            //         // បងអាចថែម field ផ្សេងៗទៀតតាម table ជាក់ស្តែង
            //     ]);

            //     // Update status របស់ register បើបង់គ្រប់
            //     if ($request->amount_paid >= $request->amount_due) {
            //         $register->update(['status' => 'paid']);
            //     } else {
            //         $register->update(['status' => 'partial']);
            //     }
            // }



            DB::commit();

            $enrollment->load(['academicYear', 'shift', 'generation', 'major', 'majorDegreeLevel']);

            return response()->json([
                'success' => true,
                'message' => '  បានជោគជ័យ!',

                'data' => [
                    'academic_year' => $enrollment->academicYear->name, // កែមក camelCase
                    'shift' => $enrollment->shift->name,

                    // កែឈ្មោះ relation ឱ្យត្រូវនឹង Model (generation)
                    'generation' => $enrollment->generation ? $enrollment->generation->name : 'N/A',

                    'major' => $enrollment->major->name,

                    // កែឈ្មោះ relation ឱ្យត្រូវនឹង Model (majorDegreeLevel)
                    'degree' => $enrollment->majorDegreeLevel ? $enrollment->majorDegreeLevel->name : 'N/A',

                    'year_level' => $year_level,
                    'payment_status' => $request->amount_due <= $request->amount_paid ? 'paid' : 'partial',
                ],



            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => '❌ មានបញ្ហា! មិនអាចបញ្ចូលទិន្នន័យបានទេ។',
                'error' => $e->getMessage()
            ], 500);

        }
    }


    public function history($studentId)
    {
        try {
            $student = Student::with([
                'enrollments' => function ($q) {
                    $q->with([

                        'shift:id,name_kh as name',
                        'generation:id,generations as name',
                        'academicYear:id,name',

                        'majorDegreeLevel.degreeLevel:id,name',
                        'majorDegreeLevel.major:id,name',

                        'registers' => function ($r) {
                            $r->with([
                                'majorPricing',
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
                            'majorPricing',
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
            DB::beginTransaction();
            $register = StudentRegister::with(['student', 'majorPricing'])->findOrFail($request->student_register_id);
            $student = $register->student;
            $pricing = $register->majorPricing;
            $user = $student->user; // ទាញយក User ដើម្បីទៅរក Wallet
            $amountDue = $pricing->final_fee ?? $register->tuition_fee;

            if ($request->payment_method === 'wallet') {
                $wallet = $user->wallet;


                if (!$wallet || $wallet->balance < $request->amount_paid) {
                    return response()->json([
                        'success' => false,
                        'message' => 'សមតុល្យក្នុងកាបូបមិនគ្រប់គ្រាន់ ឬមិនទាន់មានកាបូបលុយ'
                    ], 400);
              }

                // កាត់លុយចេញពី Wallet
                $wallet->decrement('balance', $request->amount_paid);

                // កត់ត្រាចូលក្នុង Table Transactions (Audit History)
                \App\Models\Transaction::create([
                    'user_id' => $user->id,
                    'wallet_id' => $wallet->id,
                    'amount' => $request->amount_paid,
                    'type' => 'debit', // ដកលុយចេញ
                    'category' => 'tuition_fee',
                    'description' => "បង់ថ្លៃសិក្សាសម្រាប់កូដសិស្ស: {$student->code}",
                    'reference_id' => $register->id,
                    'reference_type' => StudentRegister::class,
                ]);

            }




            // 🔹 ២. គណនាទឹកប្រាក់នៅសល់
            $totalPaidBefore = StudentPayment::where('student_register_id', $register->id)->sum('amount_paid');
            $newTotalPaid = $totalPaidBefore + $request->amount_paid;
            $balance = $amountDue - $newTotalPaid;

            $status = $balance <= 0 ? 'paid' : ($balance < $amountDue ? 'partial' : 'unpaid');

            // រក្សាទុករូបភាព
            $receiptPath = null;
            if ($request->hasFile('receipt_image')) {
                $receiptPath = $request->file('receipt_image')->store('receipts', 'public');
            }





            // 🔹 បង្កើតការបង់ប្រាក់ថ្មី (រក្សាប្រវត្តិទុក)
            $payment = StudentPayment::create([
                'student_id' => $student->id,
                'student_enrollment_id' => $register->student_enrollment_id,
                'student_register_id' => $register->id,
                'major_id' => $pricing->majorDegreeLevel->major_id ?? null,
                'academic_year_id' => $pricing->academic_year_id ?? null,
                'major_pricing_id' => $pricing->id ?? null,
                'amount_due' => $amountDue,
                'amount_paid' => $request->amount_paid,
                'balance' => max($balance, 0),
                'payment_status' => $status,
                'payment_method' => $request->payment_method ?? 'Cash',
                'payment_method_id' => $request->payment_method_id,
                'transaction_ref' => 'PAY-' . strtoupper(uniqid()),
                'payment_date' => Carbon::now(),
                'created_by' => auth()->id(),
                'receipt_image' => $receiptPath, // ✅ រូបវិក្កយបត្រ

            ]);




            DB::commit();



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
                    "url"    => url('student-payments/show/' . $payment->id),
                ],
                ])
                ->warning("រងចាំការពិនិត្យ")
        );



            // TelegramFluent::make()
            //     ->chat("7797068349")
            //     ->title("💰 វិក្កយបត្របង់ប្រាក់ថ្មី{$payment->transaction_ref}")
            //     ->subtitle("ស្ថានភាព៖ រងចាំការពិនិត្យ")
            //     ->nav(["Dashboard", "Payments", "Students"])
            //     ->message(
            //         "👤 សិស្ស: {$student->userInformation->full_name}\n" .
            //             "🆔 កូដសិស្ស: {$student->code}\n" .
            //             "💵 ប្រាក់បានបង់: " . number_format($payment->amount_paid, 2) . " $\n" .
            //             "📅 កាលបរិច្ឆេទ: " . now()->format('Y-m-d H:i')
            //     )
            //     ->footer("ផ្ញើដោយប្រព័ន្ធ Student Management System")
            //     ->send();



            // 2. System Notification (Database)
            // NotificationService::toAdmins()
            //     ->title("💰 វិក្កយបត្របង់ប្រាក់ថ្មី")
            //     ->subtitle("👤 {$student->userInformation->full_name}")
            //     ->icon("💳")
            //     ->tags(["payment", "invoice", "student"])
            //     ->category("student_payment")
            //     ->priority(1)
            //     ->meta([
            //         "student_id"   => $student->id,
            //         "payment_id"   => $payment->id,
            //         "amount_paid"  => $payment->amount_paid,
            //         "paid_at"      => now()->format("Y-m-d H:i"),
            //     ])

            //     ->message(
            //         "សិស្ស {$student->userInformation->full_name} បានបង់ប្រាក់ចំនួន " .
            //             number_format($payment->amount_paid, 2) . " $"
            //     )

            //     ->actions([
            //         [
            //             "label" => "👁 មើលវិក្កយបត្រ",
            //             "action" => "open_url",
            //             "type" => "primary",
            //         "url"    => url('student-payments/show/' . $payment->id),
            //     ],
            //     ])
            //     ->warning("រងចាំការពិនិត្យ")
            //     ->send();




            return response()->json([
                'success' => true,
                'message' => $status === 'paid'
                    ? '✅ បង់ប្រាក់គ្រប់ចំនួនរួចរាល់'
                    : '💰 បង់ប្រាក់ជោគជ័យ (នៅសល់ ' . number_format(max($balance, 0), 2) . '$)  ',
                'data' => [
                    'payment' => $payment,
                    'total_paid' => $newTotalPaid,
                    'balance' => max($balance, 0),
                    'status' => $status,
                ]
            ]);


        } catch (\Exception $e) {
            DB::rollBack();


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
        $payment = \App\Models\Educational\StudentPayment::find($id);

        if (!$payment) {
            return response()->json(['success' => false, 'message' => 'រកមិនឃើញការបង់ប្រាក់នេះ'], 404);
        }
        try {
            if ($payment->receipt_image && \Storage::disk('public')->exists($payment->receipt_image)) {
                \Storage::disk('public')->delete($payment->receipt_image);
            }

            $payment->delete();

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
            DB::beginTransaction();

            $enrollment = StudentEnrollment::with(['registers', 'payments'])->findOrFail($enrollmentId);

            // 🧩 លុប Student Registers ទាក់ទងនឹង enrollment នេះ
            if ($enrollment->registers && $enrollment->registers->count() > 0) {
                StudentRegister::where('student_enrollment_id', $enrollmentId)->delete();
            }

            // 💰 លុប Student Payments ទាក់ទងនឹង enrollment នេះ
            if ($enrollment->payments && $enrollment->payments->count() > 0) {
                StudentPayment::where('student_enrollment_id', $enrollmentId)->delete();
            }

            // 🗑️ លុប Enrollment ខ្លួនឯង
            $enrollment->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'លុបការចុះឈ្មោះសិក្សាបានជោគជ័យ ✅'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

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
