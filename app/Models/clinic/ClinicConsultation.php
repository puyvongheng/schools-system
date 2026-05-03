<?php

namespace App\Models\clinic;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicConsultation extends Model
{
    use HasFactory;

    protected $table = 'clinic_consultations';

    protected $fillable = ['appointment_id', 'symptoms', 'diagnosis', 'notes'];

    public function appointment()
    {
        return $this->belongsTo(ClinicAppointment::class, 'appointment_id');
    }

    public function prescriptions()
    {
        return $this->hasMany(ClinicPrescription::class, 'consultation_id');
    }

    public function billing()
    {
        return $this->hasOne(ClinicBilling::class, 'consultation_id');
    }
}
