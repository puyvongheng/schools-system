<?php

namespace App\Models\Educational\RoomManagement;

use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\RoomManagement\{Building, Room};
class Floor extends Model
{
    protected $fillable = [
        'building_id',
        'name',
        'floor_number',
        'width',
        'height',
    ];

    public function building()
    {
        return $this->belongsTo(Building::class);
    }

    public function rooms()
    {
        return $this->hasMany(Room::class);
    }
}
