<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentAttendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_enrollment_id',   // real FK in DB
        'subject_id',
        'attendance_date',
        'status',
        'remarks',
    ];

    // Attendance belongs to an enrollment row
    public function enrollment()
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    // Convenience: reach the student through enrollment
    public function student()
    {
        return $this->hasOneThrough(
            Student::class,
            StudentEnrollment::class,
            'id',         // FK on student_enrollments
            'id',         // FK on students
            'student_enrollment_id', // local key on student_attendances
            'student_id'  // local key on student_enrollments
        );
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }
}
