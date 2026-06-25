<?php

namespace App\Models\Educational\Student;

use App\Models\Educational\Structure\MajorDegreeLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentRegistration extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'student_registrations';

    protected $fillable = [
        'student_id',
        'academic_year_id',
        'major_degree_level_id',
        'year_level',
        'created_by',
    ];

    protected $casts = [
        'major_degree_level_id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(\App\Models\Educational\Calendar\AcademicYear::class);
    }

    public function majorDegreeLevel()
    {
        return $this->belongsTo(MajorDegreeLevel::class, 'major_degree_level_id');
    }

    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class, 'student_registration_id');
    }
}
