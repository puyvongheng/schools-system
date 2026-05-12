<?php

namespace App\Models\Educational\Student;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Models\Payment\PaymentMethod;
use App\Models\User;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;


class StudentPayment extends Model
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'amount_paid', 
                'balance', 
                'payment_status', 
                'verify_status',
                'payment_method_id',
                'remarks'
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('payment')
            ->setDescriptionForEvent(function (string $eventName) {
                $studentName = $this->student?->userInformation ? ($this->student->userInformation->first_name . ' ' . $this->student->userInformation->last_name) : 'Unknown';
                return "payment_{$eventName}|{\"name\":\"{$studentName}\", \"amount\":\"{$this->amount_paid}\"}";
            });
    }

    protected $table = 'student_payments';

    protected $fillable = [
        'student_id',
        'student_enrollment_id',
        'student_registration_id',
        'amount_due',
        'date_due',
        'amount_paid',
        'balance',
        'payment_status',
        'transaction_ref',
        'payment_date',
        'payment_method_id',
        'created_by',
        'receipt_image',
        'verify_status',
        'verified_by',
        'verified_at',
        'remarks',
        'dms_student_room_assignment_id',
    ];

    protected $casts = [
        'student_id' => 'integer',
        'student_enrollment_id' => 'integer',
        'amount_due' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'balance' => 'decimal:2',
        'payment_status' => 'string',
        'transaction_ref' => 'string',
        'date_due' => 'date',
        'payment_date' => 'date',
        'payment_method_id' => 'integer',
        'created_by' => 'integer',
        'receipt_image' => 'string',
        'verify_status' => 'string',
        'verified_by' => 'integer',
        'verified_at' => 'datetime',
        'remarks' => 'string',
    ];

    protected static function booted()
    {
        static::creating(function ($payment) {
            if (!$payment->verify_status) {
                // Check if payment method is wallet
                $isWallet = false;
                if ($payment->paymentMethod) {
                    $isWallet = strpos(strtolower($payment->paymentMethod->slug ?? ''), 'wallet') !== false;
                }
                $payment->verify_status = $isWallet ? 'verified' : 'pending';
            }
        });
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
    public function enrollment()
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    public function assignment()
    {
        return $this->belongsTo(\App\Models\Educational\dms\StudentRoomAssignment::class, 'dms_student_room_assignment_id');
    }

    public function registration()
    {
        return $this->belongsTo(StudentRegistration::class, 'student_registration_id');
    }


    public function academicYear()
    {
        return $this->enrollment->curriculum?->academicYear;
    }




    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }







    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeFilter($query, array $filters)
    {
        return $query->when($filters['search'] ?? null, function ($q, $search) {
            $q->whereHas('student', function ($sq) use ($search) {
                $sq->where('code', 'like', "%{$search}%")
                    ->orWhereHas('userInformation', function ($u) use ($search) {
                        $u->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    });
            });
        })
            ->when($filters['payment_status'] ?? null, fn($q, $v) => $q->where('payment_status', $v))
            ->when($filters['verify_status'] ?? null, fn($q, $v) => $q->where('verify_status', $v))
            ->when($filters['major_degree_level_id'] ?? null, function ($q, $v) {
                $q->whereHas('enrollment.curriculum', fn($c) => $c->where('major_degree_level_id', $v));
            })
            ->when($filters['year_level'] ?? null, function ($q, $v) {
                $q->whereHas('enrollment.curriculum', fn($c) => $c->where('year_level', $v));
            })
            ->when($filters['payment_method_id'] ?? null, fn($q, $v) => $q->where('payment_method_id', $v))
            ->when($filters['due_status'] ?? null, function ($q, $v) {
                if ($v == 'overdue') {
                    $q->where('balance', '>', 0)->where('date_due', '<', now());
                } elseif ($v == 'due_soon') {
                    $q->where('balance', '>', 0)->whereBetween('date_due', [now(), now()->addDays(7)]);
                }
            })
            ->when($filters['from_date'] ?? null, fn($q, $v) => $q->whereDate('payment_date', '>=', $v))
            ->when($filters['to_date'] ?? null, fn($q, $v) => $q->whereDate('payment_date', '<=', $v));
    }

    /**
     * Delete a payment and its associated receipt image.
     */
    public static function destroyPayment($id)
    {
        $payment = self::findOrFail($id);
        if ($payment->receipt_image && \Illuminate\Support\Facades\Storage::disk('public')->exists($payment->receipt_image)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($payment->receipt_image);
        }
        return $payment->delete();
    }

    /**
     * Process a student payment with business logic.
     */
    public static function processPayment(array $data, $receiptFile = null)
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($data, $receiptFile) {
            $enrollment = StudentEnrollment::with(['student', 'curriculum.majorDegreeLevel.major'])->findOrFail($data['student_enrollment_id']);
            $student = $enrollment->student;
            $curriculum = $enrollment->curriculum;
            $user = $student->user;
            $amountDue = $enrollment->final_fee ?? $curriculum->price ?? 0;
            $amountPaid = $data['amount_paid'];

            if (isset($data['payment_method_id'])) {
                $paymentMethod = PaymentMethod::find($data['payment_method_id']);
                if ($paymentMethod && strpos(strtolower($paymentMethod->slug ?? ''), 'wallet') !== false) {
                    $wallet = $user?->wallet;
                    if (!$wallet || $wallet->balance < $amountPaid) {
                        throw new \Exception('សមតុល្យក្នុងកាបូបមិនគ្រប់គ្រាន់ ឬមិនទាន់មានកាបូបលុយ');
                    }
                    $wallet->decrement('balance', $amountPaid);
                }
            }

            $totalPaidBefore = self::where('student_enrollment_id', $enrollment->id)->sum('amount_paid');
            $newTotalPaid = $totalPaidBefore + $amountPaid;
            $balance = $amountDue - $newTotalPaid;
            $status = $balance <= 0 ? 'paid' : ($balance < $amountDue ? 'partial' : 'unpaid');

            $receiptPath = $receiptFile ? $receiptFile->store('receipts', 'public') : null;

            return self::create([
                'student_id' => $student->id,
                'student_registration_id' => $enrollment->student_registration_id, // Link to Parent Registration
                'student_enrollment_id' => $enrollment->id,
                'amount_due' => $amountDue,
                'amount_paid' => $amountPaid,
                'balance' => max($balance, 0),
                'payment_status' => $status,
                'payment_method_id' => $data['payment_method_id'] ?? 1,
                'transaction_ref' => 'PAY-' . strtoupper(uniqid()),
                'payment_date' => \Carbon\Carbon::now(),
                'created_by' => auth()->id(),
                'receipt_image' => $receiptPath,
            ]);
        });
    }
}
