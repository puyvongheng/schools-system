<?php

namespace App\Models\Educational\RoomManagement;
use Illuminate\Database\Eloquent\Model;

class ItemType extends Model
{
    protected $fillable = [
        'name', 
        'icon'
        ];

    public function items()
    {
        return $this->hasMany(RoomItem::class);
    }
}
