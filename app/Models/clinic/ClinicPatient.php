<?php

namespace App\Models\clinic;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicPatient extends Model
{
    use HasFactory;

    protected $table = 'clinic_patients';

    protected $fillable = ['full_name', 'gender', 'phone', 'address', 'dob'];

    protected $casts = ['dob' => 'date'];

    public function appointments()
    {
        return $this->hasMany(ClinicAppointment::class, 'patient_id');
    }

    public function medicalRecords()
    {
        return $this->hasMany(ClinicMedicalRecord::class, 'patient_id')->orderBy('created_at', 'desc');
    }

    public function billing()
    {
        return $this->hasMany(ClinicBilling::class, 'patient_id');
    }
}
