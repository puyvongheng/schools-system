<?php

namespace App\Models\Educational;

use App\Models\Educational\RoomManagement\Room;
use Illuminate\Database\Eloquent\Model;


class Timetable extends Model
{
    protected $table = 'timetables';

    protected $fillable = [
        'major_id',
        'academic_year_id',
        'major_degree_level_id',
        'time_slots_id',
        'shift_id',
        'subject_id',
        'room_id',
        'teacher_id',
        'semester_id',
        'batch',
        'year_level',
        'generation_id'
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

    public function major()
    {
        return $this->belongsTo(Major::class);
    }

    public function subject()
    {
        return $this->belongsTo(\App\Models\Educational\Subject::class, 'subject_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function generation()
    {
        return $this->belongsTo(\App\Models\Educational\AcademicYear::class, 'generation_id');
    }


    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }
}
