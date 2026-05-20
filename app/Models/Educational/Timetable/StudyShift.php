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

    protected $table = 'academic_study_shifts';

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('study_shift')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created'  => "study_shift_created|{\"name\":\"{$this->name}\"}",
                'updated'  => "study_shift_updated|{\"name\":\"{$this->name}\"}",
                'deleted'  => "study_shift_deleted|{\"name\":\"{$this->name}\"}",
                default    => "study_shift_triggered|{\"event\":\"{$eventName}\",\"name\":\"{$this->name}\"}",
            });
    }

    protected static function booted()
    {
        static::saved(fn() => Cache::forget('shifts_list'));
        static::deleted(fn() => Cache::forget('shifts_list'));
    }

    public static function getCachedList()
    {
        return Cache::rememberForever('shifts_list', function () {
            return self::select('id', 'name')->get();
        });
    }


    protected $fillable = [
        'name',
    ];

    protected $casts = [
        'name' => 'string',
    ];

    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class, 'shift_id');
    }
}
