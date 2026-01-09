<?php

namespace App\Models\Educational\PublicRegister;

use App\Models\Educational\MajorPricing;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;




class Applicant extends Model
{
    use HasFactory;

    protected $table = 'applicants';

    protected $fillable = [
        'user_id',
        'app_no',
        'first_name',
        'last_name',
        'latin_first_name',
        'latin_last_name',
        'job',
        'note',


        'gender',
        'dob',
        'major_degree_level_id',
        'major_pricing_id',
        'phone',
        'shift_id',
        'photo',
        'status',
    ];

    public function majorPricing()
    {
        return $this->belongsTo(
            MajorPricing::class,
            'major_pricing_id'
        );
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function majorDegreeLevel()
    {
        return $this->belongsTo(\App\Models\Educational\MajorDegreeLevel::class, 'major_degree_level_id');
    }

    public function shift()
    {
        return $this->belongsTo(\App\Models\Educational\StudyShift::class, 'shift_id');
    }



    public function details()
    {
        return $this->hasOne(ApplicantDetail::class, 'applicant_id');
    }

    // ✅ 1. Relationship សម្រាប់យក List ការបង់ប្រាក់ទាំងអស់ (History)
    public function payments()
    {
        return $this->hasMany(ApplicantPayment::class);
    }

    // 🔥 2. Relationship សម្រាប់យកតែការបង់ប្រាក់ចុងក្រោយ (Current Payment)
    // ដាក់អាមួយនេះទៅគឺបាត់ Error ហើយបង!
    public function payment()
    {
        return $this->hasOne(ApplicantPayment::class)->latestOfMany();
    }
}
