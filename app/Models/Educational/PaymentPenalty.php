<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentPenalty extends Model
{
    use HasFactory;

    protected $fillable = [
        'registrations_payment_id',
        'amount',
        'reason',
        'applied_at',
        'paid'
    ];

    public function registrationsPayment()
    {
        return $this->belongsTo(RegistrationsPayment::class, 'registrations_payment_id');
    }
}
