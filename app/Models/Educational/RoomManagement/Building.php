<?php

namespace App\Models\Educational\RoomManagement;
use App\Models\Educational\RoomManagement\Floor;
use Illuminate\Database\Eloquent\Model;

class Building extends Model
{
    protected $fillable = [
        'name',
        'width',
        'height',
        'floors',
   
    ];



    public function floors()
    {
        return $this->hasMany(Floor::class);
    }
}
