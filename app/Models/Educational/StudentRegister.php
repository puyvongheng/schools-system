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
        'major_pricing_id',
        'subject_id',
        'tuition_fee',
        'status',
        'student_register_id',
        // 'curriculum_id', // 👈 បន្ថែម curriculum_id នៅទីនេះ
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

    public function majorPricing()
    {
        return $this->belongsTo(MajorPricing::class, 'major_pricing_id');
    }


    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }
}
