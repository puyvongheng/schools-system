<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Model;

class TeacherTeachingTime extends Model
{
    protected $table = 'teacher_teaching_time';

    protected $fillable = [
        'teacher_id',
        'time_slot_id',
        'note',
    ];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function timeSlot()
    {
        return $this->belongsTo(TimeSlot::class, 'time_slot_id');
    }
    
}
