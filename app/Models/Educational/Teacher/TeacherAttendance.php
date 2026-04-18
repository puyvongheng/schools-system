<?php

namespace App\Models\Educational\Teacher;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Structure\{Subject, Major};
use App\Models\Educational\Calendar\{AcademicYear, Semester};

class TeacherAttendance extends Model
{
    use HasFactory;

    protected $table = 'teacher_attendances';

    protected $fillable = [
        'teacher_id',
        'subject_id',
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

    // Accessors
    public function getDurationFormattedAttribute()
    {
        $hours = floor($this->duration_minutes / 60);
        $minutes = $this->duration_minutes % 60;
        return "{$hours}h:{$minutes}mn";
    }
}
