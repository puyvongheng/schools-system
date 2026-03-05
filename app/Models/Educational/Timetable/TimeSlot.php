<?php

namespace App\Models\Educational\Timetable;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class TimeSlot extends Model
{
    protected $table = 'time_slots';

    protected $fillable = [
        'shift_id',
        'slot_type',
        'label',
        'session_time_start',
        'session_time_end',
        'session_day',
        'is_active',
    ];

    protected $casts = [
        'shift_id' => 'integer',
        'slot_type' => 'string',
        'label' => 'string',
        'session_time_start' => 'string',
        'session_time_end' => 'string',
        'session_day' => 'string',
        'is_active' => 'boolean',
    ];

    protected function sessionTimeStart(): Attribute
    {
        return Attribute::make(
            get: fn($value) => $value ? date('H:i', strtotime($value)) : null
        );
    }

    protected function sessionTimeEnd(): Attribute
    {
        return Attribute::make(
            get: fn($value) => $value ? date('H:i', strtotime($value)) : null
        );
    }


    public function shift()
    {
        return $this->belongsTo(StudyShift::class, 'shift_id');
    }



    public function teachers()
    {
        return $this->belongsToMany(Teacher::class, 'teacher_teaching_time', 'time_slot_id', 'teacher_id');
    }
}
