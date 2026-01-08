<?php

namespace App\Models\Educational;

use App\Models\Educational\Course;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;



class ClassRegistrationPending extends Model
{
    use HasFactory;

    protected $table = 'class_registration_pending';

    protected $fillable = [
        'code',
        'telegram_user_id',
        'education_level_id',
        'course_id',
        'academic_year_id',
        'semester_id',
        'first_name',
        'last_name',
        'latin_first_name',
        'latin_last_name',
        'email',
        'phone',
        'school_id',
        'status'
    ];



    public function course()
    {
        return $this->belongsTo(Course::class);
    }

}
