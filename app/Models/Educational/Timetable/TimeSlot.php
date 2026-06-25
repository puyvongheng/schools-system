<?php

namespace App\Models\Educational\Timetable;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

enum SessionDay: string
{
    case Monday = 'Mon';
    case Tuesday = 'Tue';
    case Wednesday = 'Wed';
    case Thursday = 'Thu';
    case Friday = 'Fri';
    case Saturday = 'Sat';
    case Sunday = 'Sun';
}

enum SlotType: string
{
    case Official = 'official';
    case ShortCourse = 'short_course';
    case Mixed = 'mixed';
}

class TimeSlot extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'timetables_time_slots';

    protected $fillable = [
        'shift_id',
        'slot_type',
        'session_day',
        'label',
        'session_time_start',
        'session_time_end',
    ];

    protected $casts = [
        'shift_id' => 'integer',
        'slot_type' => SlotType::class,
        'session_day' => SessionDay::class,
        'session_time_start' => 'string',
        'session_time_end' => 'string',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'shift_id',
                'session_day',
                'session_time_start',
                'session_time_end',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('time_slot')
            ->setDescriptionForEvent(fn (string $eventName) => "time_slot_{$eventName}|{\"name\":\"{$this->session_time_start}-{$this->session_time_end}\"}"
            );
    }

    // -------------------------
    // Cache
    // -------------------------
    protected static function booted()
    {
        $clearCache = function ($timeSlot) {
            Cache::forget('time_slots_list_all');
            Cache::forget('time_slots_list_'.$timeSlot->shift_id);
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public static function getCachedList($shiftId = null)
    {
        $cacheKey = 'time_slots_list_'.($shiftId ?? 'all');

        return Cache::rememberForever($cacheKey, function () use ($shiftId) {
            return self::when($shiftId, fn ($q) => $q->where('shift_id', $shiftId))
                ->orderBy('session_time_start')
                ->get();
        });
    }

    // -------------------------
    // Accessors (time format)
    // -------------------------
    protected function sessionTimeStart(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? date('H:i', strtotime($value)) : null
        );
    }

    protected function sessionTimeEnd(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? date('H:i', strtotime($value)) : null
        );
    }

    // -------------------------
    // Relations
    // -------------------------
    public function shift()
    {
        return $this->belongsTo(StudyShift::class, 'shift_id');
    }

    public function teachers()
    {
        return $this->belongsToMany(
            Teacher::class,
            'teacher_teaching_time',
            'time_slot_id',
            'teacher_id'
        );
    }
}
