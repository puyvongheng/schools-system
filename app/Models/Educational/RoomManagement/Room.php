<?php

namespace App\Models\Educational\RoomManagement;

use Illuminate\Database\Eloquent\Model;

use App\Models\Educational\RoomManagement\Floor;
use App\Models\Educational\RoomManagement\RoomItem;


class Room extends Model
{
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
