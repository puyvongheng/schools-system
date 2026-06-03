<?php

namespace App\Models\Educational\Timetable;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Room extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'timetables_rooms';

    protected $fillable = [
        'name',
    ];

    protected $casts = [
        'name' => 'string',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('room')
            ->setDescriptionForEvent(fn (string $eventName) => match ($eventName) {
                'created' => "room_created|{\"name\":\"{$this->name}\"}",
                'updated' => "room_updated|{\"name\":\"{$this->name}\"}",
                'deleted' => "room_deleted|{\"name\":\"{$this->name}\"}",
                default => "room_triggered|{\"event\":\"{$eventName}\",\"name\":\"{$this->name}\"}",
            });
    }

    /**
     * The "booted" method of the model.
     * Automatically clear cache when a room is created, updated, or deleted.
     */
    protected static function booted()
    {
        static::saved(function ($room) {
            Cache::forget('rooms_list');
        });

        static::deleted(function ($room) {
            Cache::forget('rooms_list');
        });
    }

    /**
     * Get the cached list of rooms.
     * This keeps the cache logic centralized inside the model.
     * Use this anywhere you need the room dropdown data!
     */
    public static function getCachedList()
    {
        return Cache::rememberForever('rooms_list', function () {
            return self::select('id', 'name')->get();
        });
    }
}
