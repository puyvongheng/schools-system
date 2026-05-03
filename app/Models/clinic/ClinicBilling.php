<?php

namespace App\Models\clinic;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicBilling extends Model
{
    use HasFactory;

    protected $table = 'clinic_billing';

    protected $fillable = [
        'patient_id',
        'consultation_id',
        'consultation_fee',
        'medicine_fee',
        'total',
        'payment_method',
        'status',
        'paid_at',
    ];

    protected $casts = [
        'consultation_fee' => 'decimal:2',
        'medicine_fee' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(ClinicPatient::class, 'patient_id');
    }

    public function consultation()
    {
        return $this->belongsTo(ClinicConsultation::class, 'consultation_id');
    }

    public function items()
    {
        return $this->hasMany(ClinicBillingItem::class, 'billing_id');
    }
}
