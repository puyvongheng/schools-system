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

    protected $casts = [
        'student_enrollment_id' => 'integer',
        'subject_id' => 'integer',
        'attendance_date' => 'date:Y-m-d',
        'remarks' => 'string',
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

    public function scopeFilter($query, array $filters)
    {
        return $query->when($filters['search'] ?? null, function ($q, $search) {
            $q->whereHas('student.userInformation', function ($sq) use ($search) {
                $sq->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%");
            });
        })
        ->when($filters['student_enrollment_id'] ?? null, fn($q, $v) => $q->where('student_enrollment_id', $v))
        ->when($filters['subject_id'] ?? null, fn($q, $v) => $q->where('subject_id', $v))
        ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
        ->when($filters['date_from'] ?? null, fn($q, $v) => $q->whereDate('attendance_date', '>=', $v))
        ->when($filters['date_to'] ?? null, fn($q, $v) => $q->whereDate('attendance_date', '<=', $v))
        ->when($filters['month'] ?? null, function ($q, $v) {
            $q->whereYear('attendance_date', substr($v, 0, 4))
              ->whereMonth('attendance_date', substr($v, 5, 2));
        });
    }
}
