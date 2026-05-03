<?php

namespace App\Models\clinic;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicMedicalRecord extends Model
{
    use HasFactory;

    protected $table = 'clinic_medical_records';

    protected $fillable = ['patient_id', 'record'];

    public function patient()
    {
        return $this->belongsTo(ClinicPatient::class, 'patient_id');
    }
}
