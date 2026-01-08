<?php

namespace App\Models\Educational;

use App\Models\Educational\Course;
use App\Models\Educational\Major;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class ClassRegistration extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'student_id',
        'class_id',
        'subject_id',
        'major_id',
        'academic_year_id',
        'semester_id',
        'education_level_id',
        'desk_id',
        'invoice_id',
        'teaching_session_id'
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function major()
    {
        return $this->belongsTo(Major::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}
