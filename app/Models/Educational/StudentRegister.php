<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentRegister extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'student_enrollment_id',
        'subject_id',
        'tuition_fee',
        'status',
        'student_register_id',
    ];

    protected $casts = [
        'student_id' => 'integer',
        'student_enrollment_id' => 'integer',
        'subject_id' => 'integer',
        'tuition_fee' => 'decimal:2',
        'status' => 'string',
        'student_register_id' => 'integer',
    ];


    // public function curriculum()
    // {
    //     return $this->belongsTo(Curriculum::class, 'curriculum_id');
    // }

 

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
    public function payments()
    {
        return $this->hasMany(StudentPayment::class, 'student_register_id');
    }

    public function studentEnrollment()
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }




    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }
}
