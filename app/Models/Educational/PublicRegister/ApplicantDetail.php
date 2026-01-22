<?php

namespace App\Models\Educational\PublicRegister;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApplicantDetail extends Model
{
    use HasFactory;

    protected $table = 'applicant_details';

    protected $fillable = [
        'applicant_id',


        'father_first_name',
        'father_last_name',
        'father_phone',
        'father_job',


        'mother_first_name',
        'mother_last_name',
        'mother_phone',
        'mother_job',

        'high_school_name',
        'high_school_year',
        'high_school_diploma_image',
        'diploma_grade',

        'identity_card_photo',

        'pob_province',
        'pob_district',
        'pob_commune',
        'pob_village',
        'pob_address_detail',

        
        'current_province',
        'current_district',
        'current_commune',
        'current_village',
        'current_address_detail',
    ];

    public function applicant()
    {
        return $this->belongsTo(Applicant::class, 'applicant_id');
    }
}
