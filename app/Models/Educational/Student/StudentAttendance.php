<?php

namespace App\Models\Educational\Student;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Structure\Subject;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class StudentAttendance extends Model
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'student_enrollment_id', 
                'subject_id', 
                'status', 
                'attendance_date', 
                'session'
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('student_attendance')
            ->setDescriptionForEvent(function (string $eventName) {
                $studentName = $this->enrollment?->student?->userInformation ? ($this->enrollment->student->userInformation->first_name . ' ' . $this->enrollment->student->userInformation->last_name) : 'Unknown';
                $subjectName = $this->subject?->name ?? 'Unknown';
                return "student_attendance_{$eventName}|{\"name\":\"{$studentName}\", \"subject\":\"{$subjectName}\", \"date\":\"{$this->attendance_date?->format('d/m/Y')}\"}";
            });
    }

    protected $fillable = [
        'student_id',
        'student_enrollment_id',
        'subject_id',
        'time_slots_id',
        'session',
        'attendance_date',
        'status',
        'remarks',
    ];

    protected $casts = [
        'student_id' => 'integer',
        'student_enrollment_id' => 'integer',
        'subject_id' => 'integer',
        'time_slots_id' => 'integer',
        'session' => 'integer',
        'attendance_date' => 'date:Y-m-d',
        'remarks' => 'string',
    ];

    // Attendance belongs to an enrollment row
    public function enrollment()
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    public function teacherAttendance()
    {
        return $this->belongsTo(\App\Models\Educational\Teacher\TeacherAttendance::class, 'subject_id', 'subject_id')
            ->whereColumn('attendance_date', 'attendance_date')
            ->whereColumn('session', 'session');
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

    public function timeSlot()
    {
        return $this->belongsTo(\App\Models\Educational\Timetable\TimeSlot::class, 'time_slots_id');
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
