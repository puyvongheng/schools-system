<?php

namespace App\Models\clinic;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicDoctor extends Model
{
    use HasFactory;

    protected $table = 'clinic_doctors';

    protected $fillable = ['user_id', 'specialization', 'experience_years'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function appointments()
    {
        return $this->hasMany(ClinicAppointment::class, 'doctor_id');
    }
}
