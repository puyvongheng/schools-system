<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Student;
use App\Models\Educational\StudentEnrollment;
use App\Models\Educational\MajorPricing;
use App\Models\Educational\Subject;

class StudentRegister extends Model
{
    use HasFactory;

    /**
     * 🔖 Table name (for clarity)
     */

    /**
     * 🧾 Mass assignable attributes
     */
    protected $fillable = [
        'student_id',
        'student_enrollment_id',
        'major_pricing_id',
        'subject_id',
        'tuition_fee',
        'status',
        'student_register_id',
    ];


    /**  
     * 🧩 សិស្សដែលបានចុះវគ្គសិក្សា
     */
    public function student()
    {
        return $this->belongsTo(Student::class);
    }
    public function payments()
    {
        return $this->hasMany(StudentPayment::class, 'student_register_id');
    }


    /**
     * 🧩 ការចុះឈ្មោះសិក្សាប្រចាំឆ្នាំ (Student Enrollment)
     */
    public function studentEnrollment()
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    /**
     * 🧩 តម្លៃសិក្សា (Major Pricing)
     */
    public function majorPricing()
    {
        return $this->belongsTo(MajorPricing::class, 'major_pricing_id');
    }







    /**
     * 🧩 វគ្គសិក្សា (Subject) — Optional
     */
    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }
}
