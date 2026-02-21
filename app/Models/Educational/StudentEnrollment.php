<?php

namespace App\Models\Educational;



use App\Models\Educational\Student;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\MajorDegreeLevel;

class StudentEnrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'academic_year_id',
        'generation_id',
        'major_id',
        'major_pricing_id',
        'major_degree_level_id',
        'shift_id',
        'year_level',
  
        'level_value',
        'status',
        // 'curriculum_id',
  
    ];


    // public function curriculum()
    // {
    //     return $this->belongsTo(Curriculum::class, 'curriculum_id');
    // }

    public function generation()
    {
        return $this->belongsTo(AcademicYear::class, 'generation_id');
    }
    public function majorDegreeLevel()
    {
        return $this->belongsTo(MajorDegreeLevel::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }


    // 🟢 1 Enrollment ជាកម្មសិទ្ធិរបស់សិស្សម្នាក់
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    // 🟢 1 Enrollment មានការចុះវគ្គសិក្សាច្រើន
    public function registers()
    {
        return $this->hasMany(StudentRegister::class, 'student_enrollment_id');
    }

    // 🟢 1 Enrollment មានការបង់ប្រាក់ច្រើន (Fix Error)
    public function payments()
    {
        return $this->hasMany(StudentPayment::class, 'student_enrollment_id');
    }


    // 🔹 ជំនាញ (Major)
    public function major()
    {
        return $this->belongsTo(Major::class);
    }

    // 🔹 តម្លៃសិក្សា (Pricing)
    public function majorPricing()
    {
        return $this->belongsTo(MajorPricing::class);
    }

    // 🔹 វេនសិក្សា (Shift)
    public function shift()
    {
        return $this->belongsTo(StudyShift::class, 'shift_id');
    }

}
