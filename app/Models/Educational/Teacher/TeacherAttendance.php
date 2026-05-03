<?php

namespace App\Models\Educational\Teacher;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Structure\{Subject, Major};
use App\Models\Educational\Calendar\{AcademicYear, Semester};
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class TeacherAttendance extends Model
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'teacher_id', 
                'subject_id', 
                'status', 
                'attendance_date', 
                'start_time', 
                'end_time',
                'teaching_type',
                'session'
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('teacher_attendance')
            ->setDescriptionForEvent(function (string $eventName) {
                $teacherName = $this->teacher?->userInformation ? ($this->teacher->userInformation->first_name . ' ' . $this->teacher->userInformation->last_name) : 'Unknown';
                $subjectName = $this->subject?->name ?? 'Unknown';
                return "teacher_attendance_{$eventName}|{\"name\":\"{$teacherName}\", \"subject\":\"{$subjectName}\", \"date\":\"{$this->attendance_date?->format('d/m/Y')}\"}";
            });
    }

    protected $table = 'teacher_attendances';

    protected $fillable = [
        'teacher_id',
        'subject_id',
        'session',
        'academic_year_id',
        'semester_id',
        'major_degree_level_id',
        'shift_id',
        'year_level',
        'generation_id',
        'attendance_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'lesson_content',
        'teaching_type',
        'status',
        'remarks',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'start_time' => 'string', // HH:mm:ss
        'end_time' => 'string',   // HH:mm:ss
        'duration_minutes' => 'integer',
        'session' => 'integer',
        'year_level' => 'integer',
        'generation_id' => 'integer',
    ];

    // Relationships
    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function majorDegreeLevel()
    {
        return $this->belongsTo(\App\Models\Educational\Structure\MajorDegreeLevel::class, 'major_degree_level_id');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function shift()
    {
        return $this->belongsTo(\App\Models\Educational\Timetable\StudyShift::class, 'shift_id');
    }

    public function generation()
    {
        return $this->belongsTo(AcademicYear::class, 'generation_id');
    }

    public function studentAttendances()
    {
        return $this->hasMany(\App\Models\Educational\Student\StudentAttendance::class, 'subject_id', 'subject_id')
            ->whereColumn('attendance_date', 'attendance_date')
            ->whereColumn('session', 'session');
    }

    // Accessors
    public function getDurationFormattedAttribute()
    {
        $hours = floor($this->duration_minutes / 60);
        $minutes = $this->duration_minutes % 60;
        return "{$hours}h:{$minutes}mn";
    }
}
