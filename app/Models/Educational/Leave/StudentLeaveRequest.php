<?php

namespace App\Models\Educational\Leave;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Educational\Calendar\{AcademicYear, Semester};

class StudentLeaveRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'student_id',
        'teacher_id',
        'subject_id',
        'academic_year_id',
        'semester_id',
        'leave_type',
        'start_date',
        'end_date',
        'reason',
        'total_days',
        'status',
        'attachment'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'total_days' => 'decimal:1',
    ];

    public function student()
    {
        return $this->belongsTo(\App\Models\Educational\Student\Student::class);
    }

    public function teacher()
    {
        return $this->belongsTo(\App\Models\Educational\Teacher\Teacher::class);
    }

    public function subject()
    {
        return $this->belongsTo(\App\Models\Educational\Structure\Subject::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function approvals()
    {
        return $this->hasMany(LeaveApproval::class, 'leave_request_id');
    }
}
