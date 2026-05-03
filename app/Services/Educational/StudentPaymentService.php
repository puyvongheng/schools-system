<?php

namespace App\Services\Educational;

use App\Models\Educational\Student\StudentRegistration;
use App\Models\Educational\Student\StudentPayment;
use Illuminate\Support\Facades\DB;
use Exception;

class StudentPaymentService
{
    /**
     * Process payment and update registration status
     */
    public function processPayment(int $registrationId, float $amountPaid, int $paymentMethodId, $paymentDate = null)
    {
        return DB::transaction(function () use ($registrationId, $amountPaid, $paymentMethodId, $paymentDate) {
            // Lock the registration record to prevent concurrent double-payments
            $registration = StudentRegistration::lockForUpdate()->findOrFail($registrationId);

            if ($amountPaid <= 0) {
                throw new Exception("ទឹកប្រាក់បង់ត្រូវតែធំជាងសូន្យ!");
            }

            // 1. Create the payment record
            $payment = StudentPayment::create([
                'student_registration_id' => $registration->id,
                'student_id'              => $registration->student_id,
                'amount_paid'             => $amountPaid,
                'payment_method_id'       => $paymentMethodId,
                'payment_date'            => $paymentDate ?? now(),
                'status'                  => 'completed',
            ]);

            // 2. Update Registration financial metrics
            $newTotalPaid = $registration->total_paid + $amountPaid;
            $newBalance   = max(0, $registration->final_fee - $newTotalPaid);
            
            // 3. Manage status based on total paid
            $status = $registration->status;
            if ($newTotalPaid >= $registration->final_fee) {
                $status = 'completed'; // Fully paid
            } elseif ($newTotalPaid > 0) {
                $status = 'active'; // Partially paid and officially 'enrolled' in status
            }

            // Save the updated tracking amounts back to registration
            $registration->update([
                'total_paid' => $newTotalPaid,
                'balance'    => $newBalance,
                'status'     => $status,
            ]);

            return $payment;
        });
    }
}
