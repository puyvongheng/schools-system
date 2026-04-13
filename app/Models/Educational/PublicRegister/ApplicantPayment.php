<?php

namespace App\Models\Educational\PublicRegister;

use App\Models\Payment\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApplicantPayment extends Model
{
    use HasFactory;

    protected $table = 'applicant_payments';

    protected $fillable = [
        'applicant_id',
        'amount',
        'payment_method',
        'payment_method_id',
        'transaction_id',
        'receipt_image',
        'payment_status',
        'verified_at',
        'verified_by',
    ];

    public function applicant()
    {
        return $this->belongsTo(Applicant::class, 'applicant_id');
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function verifier()
    {
        return $this->belongsTo(\App\Models\User::class, 'verified_by');
    }
}
