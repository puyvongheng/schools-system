<?php

namespace App\Models\clinic;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicAppointment extends Model
{
    use HasFactory;

    protected $table = 'clinic_appointments';

    protected $fillable = ['patient_id', 'doctor_id', 'appointment_date', 'status'];

    protected $casts = ['appointment_date' => 'datetime'];



    public function patient()
    {
        return $this->belongsTo(ClinicPatient::class, 'patient_id');
    }

    public function doctor()
    {
        return $this->belongsTo(ClinicDoctor::class, 'doctor_id');
    }

    public function consultation()
    {
        return $this->hasOne(ClinicConsultation::class, 'appointment_id');
    }
}
