<?php

namespace App\Models\Educational\RoomManagement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use App\Models\Educational\RoomManagement\{RoomItem, Floor};

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Room extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'floor_id', 'width', 'height'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('room')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created' => "Room \"{$this->name}\" was created.",
                'updated' => "Room \"{$this->name}\" was updated.",
                'deleted' => "Room \"{$this->name}\" was deleted.",
                default   => "Room \"{$this->name}\" triggered {$eventName}.",
            });
    }
    protected static function booted()
    {
        static::saved(fn() => Cache::forget('rooms_list'));
        static::deleted(fn() => Cache::forget('rooms_list'));
    }
    protected $fillable = [
        'name',
        'floor_id',
        'x',
        'y',
        'width',
        'height',
        'extra',
    ];

    public function floor()
    {
        return $this->belongsTo(Floor::class);
    }

    public function items()
    {
        return $this->hasMany(RoomItem::class);
    }
}
