<?php

namespace App\Models\Educational\dms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Dormitory extends Model
{
    use HasFactory;

    protected $table = 'dms_dormitories';

    protected $fillable = [
        'name',
        'location',
        'total_rooms',
    ];

    public function rooms()
    {
        return $this->hasMany(Room::class, 'dormitory_id');
    }

    public function beds()
    {
        return $this->hasManyThrough(Bed::class, Room::class, 'dormitory_id', 'room_id');
    }
}
