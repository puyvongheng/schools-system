<?php

namespace App\Models\Educational\Student;

use Illuminate\Database\Eloquent\Model;


class StudentEducation extends Model
{
    protected $table = 'student_educations';

    protected $fillable = [
        'student_id',
        'high_school_name',
        'high_school_year',
        'diploma_no',
        'diploma_grade',
    ];

    protected $casts = [
        'student_id' => 'integer',
        'high_school_name' => 'string',
        'high_school_year' => 'integer',
        'diploma_no' => 'string',
        'diploma_grade' => 'string',
    ];

    /**
     * One-to-One (belongs to Student)
     */
    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
