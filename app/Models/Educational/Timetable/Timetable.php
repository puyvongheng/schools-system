<?php

namespace App\Models\Educational\Timetable;

use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Room\Room;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Teacher\Teacher;
use Illuminate\Database\Eloquent\Model;

class Timetable extends Model
{
    protected $table = 'timetables';

    protected $fillable = [
        'time_slots_id',
        'shift_id',
        'academic_year_id',
        'generation_id',
        'semester_id',
        'year_level',
        'batch',
        'teacher_id',
        'major_degree_level_id',
        'subject_id',
        'room_id',
    ];

    protected $casts = [
        'time_slots_id' => 'integer',
        'shift_id' => 'integer',
        'academic_year_id' => 'integer',
        'generation_id' => 'integer',
        'semester_id' => 'integer',
        'year_level' => 'integer',
        'batch' => 'integer',
        'teacher_id' => 'integer',
        'major_degree_level_id' => 'integer',
        'subject_id' => 'integer',
        'room_id' => 'integer',
    ];

    public function timeSlot()
    {
        return $this->belongsTo(TimeSlot::class, 'time_slots_id');
    }

    public function majorDegreeLevel()
    {
        return $this->belongsTo(MajorDegreeLevel::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function generation()
    {
        return $this->belongsTo(AcademicYear::class, 'generation_id');
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function shift()
    {
        return $this->belongsTo(StudyShift::class, 'shift_id');
    }

    /**
     * Scope for advanced timetable filtering.
     */
    public function scopeFilter($query, array $filters)
    {
        return $query->when($filters['major_degree_level_id'] ?? null, function ($q, $v) {
            $q->where('major_degree_level_id', $v);
        })
            ->when($filters['academic_years_id'] ?? $filters['academic_year_id'] ?? null, function ($q, $v) {
                $q->where('academic_year_id', $v);
            })
            ->when($filters['batch'] ?? null, function ($q, $v) {
                $q->where('batch', $v);
            })
            ->when($filters['shift_id'] ?? null, function ($q, $v) {
                $q->whereHas('timeSlot', fn ($t) => $t->where('shift_id', $v));
            })
            ->when($filters['year_level'] ?? null, function ($q, $v) {
                $q->where('year_level', $v);
            })
            ->when($filters['generation_id'] ?? null, function ($q, $v) {
                $q->where('generation_id', $v);
            })
            ->when($filters['teacher_id'] ?? null, function ($q, $v) {
                $q->where('teacher_id', $v);
            })
            ->when($filters['room_id'] ?? null, function ($q, $v) {
                $q->where('room_id', $v);
            })
            ->when($filters['semester_id'] ?? null, function ($q, $v) {
                $q->where('semester_id', $v);
            })
            ->when($filters['day'] ?? null, function ($q, $v) {
                $q->whereHas('timeSlot', fn ($t) => $t->where('session_day', $v));
            });
    }
}
