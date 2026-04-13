<?php

namespace App\Models\Educational\Timetable;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use App\Models\Educational\Student\StudentEnrollment;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class StudyShift extends Model
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'start_time', 'end_time', 'is_weekend'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('study_shift')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created'  => "Study Shift \"{$this->name}\" was created.",
                'updated'  => "Study Shift \"{$this->name}\" was updated.",
                'deleted'  => "Study Shift \"{$this->name}\" was deleted.",
                default    => "Study Shift \"{$this->name}\" triggered {$eventName}.",
            });
    }

    protected static function booted()
    {
        static::saved(fn() => Cache::forget('shifts_list'));
        static::deleted(fn() => Cache::forget('shifts_list'));
    }


    protected $fillable = [
        'name',
        'start_time',
        'end_time',
        'is_weekend',
    ];

    protected $casts = [
        'name' => 'string',
        'start_time' => 'string',
        'end_time' => 'string',
        'is_weekend' => 'boolean',
    ];

    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class, 'shift_id');
    }
}
