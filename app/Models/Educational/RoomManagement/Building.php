<?php

namespace App\Models\Educational\RoomManagement;

use App\Models\Educational\RoomManagement\Floor;

use Illuminate\Database\Eloquent\Model;

class Building extends Model
{
    protected $fillable = [
        'name',
        'school_id',
        'width',
        'height',
        'floors',
   
    ];

    public function school()
    {
        return $this->belongsTo(\App\Models\Educational\School::class);
    }

    public function floors()
    {
        return $this->hasMany(Floor::class);
    }
}
