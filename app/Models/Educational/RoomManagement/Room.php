<?php

namespace App\Models\Educational\RoomManagement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use App\Models\Educational\RoomManagement\{RoomItem, Floor};

class Room extends Model
{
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
