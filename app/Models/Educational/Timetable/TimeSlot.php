<?php

namespace App\Models\Educational\Timetable;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class TimeSlot extends Model
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['shift_id', 'session_day', 'session_time_start', 'session_time_end', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('time_slot')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created' => "Time Slot \"{$this->session_time_start}-{$this->session_time_end}\" was created.",
                'updated' => "Time Slot \"{$this->session_time_start}-{$this->session_time_end}\" was updated.",
                'deleted' => "Time Slot \"{$this->session_time_start}-{$this->session_time_end}\" was deleted.",
                default   => "Time Slot \"{$this->session_time_start}-{$this->session_time_end}\" triggered {$eventName}.",
            });
    }

    protected $table = 'time_slots';

    protected $fillable = [
        'shift_id',
        'slot_type',
        'session_time_start',
        'session_time_end',
        'session_day',
        'is_active',
    ];

    protected $casts = [
        'shift_id' => 'integer',
        'slot_type' => 'string',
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
