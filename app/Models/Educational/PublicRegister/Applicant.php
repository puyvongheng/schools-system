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

    protected $appends = [
        'full_name',
        'full_latin_name',
    ];


    public function getFullNameAttribute()
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getFullLatinNameAttribute()
    {
        $first = $this->latin_first_name ?? '';
        $last  = $this->latin_last_name ?? '';

        return mb_strtoupper(trim("$first $last"), 'UTF-8');
    }


    public function majorPricing()
    {
        return $this->belongsTo(
            MajorPricing::class,
            'major_pricing_id'
        );
    }


    public function academicYear()
    {
        return $this->majorPricing->academicYear();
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
    public function payments()
    {
        return $this->hasMany(ApplicantPayment::class);
    }


    public function payment()
    {
        return $this->hasOne(ApplicantPayment::class)->latestOfMany();
    }
}
