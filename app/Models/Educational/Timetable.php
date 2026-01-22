<?php

namespace App\Models\Educational;

use App\Models\Educational\RoomManagement\Room;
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
}
