<?php

namespace App\Models\Educational\RoomManagement;

use Illuminate\Database\Eloquent\Model;

class RoomItem extends Model
{
    protected $fillable = [
        'room_id',
        'item_type_id',
        'code',
        'x',
        'y',
        'width',
        'height',
        'rotation',
        'is_occupied',
        'extra',
    ];

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function itemType()
    {
        return $this->belongsTo(ItemType::class);
    }
}
