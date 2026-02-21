<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Models\Educational\PaymentMethod; // ✅ ត្រឹមត្រូវ

use App\Models\User; // សម្រាប់ created_by និង verified_by


class StudentPayment extends Model
{
    use HasFactory;

    protected $table = 'student_payments';

    protected $fillable = [
        'student_id',
        'student_enrollment_id',
        'student_register_id',
        'major_id',
        'academic_year_id',
        'major_pricing_id',
        'amount_due',
        'amount_paid',
        'balance',
        'payment_status',
        'payment_method',
        'transaction_ref',
        'date_due',
        'payment_date',
        'payment_method_id',
        'created_by',
        'receipt_image',
        'verify_status',
        'verified_by',
        'verified_at',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
    public function enrollment()
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }


    public function register()
    {
        return $this->belongsTo(StudentRegister::class, 'student_register_id');
    }
 


    public function major()
    {
        return $this->belongsTo(Major::class, 'major_id');
    }
    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }


    public function majorPricing()
    {
        return $this->belongsTo(MajorPricing::class, 'major_pricing_id');
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }




  

 
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
