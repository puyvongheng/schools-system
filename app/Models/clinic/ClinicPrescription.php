<?php

namespace App\Models\clinic;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicPrescription extends Model
{
    use HasFactory;

    protected $table = 'clinic_prescriptions';

    protected $fillable = ['consultation_id', 'medicine_name', 'dosage', 'duration'];

    public function consultation()
    {
        return $this->belongsTo(ClinicConsultation::class, 'consultation_id');
    }
}
