<?php

namespace App\Models\Educational\dms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bed extends Model
{
    use HasFactory;

    protected $table = 'dms_beds';

    protected $fillable = [
        'room_id',
        'bed_number',
        'type', // single, bunk
        'position', // top, bottom
    ];

    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function assignments()
    {
        return $this->hasMany(StudentRoomAssignment::class, 'bed_id');
    }

    public function currentAssignment()
    {
        return $this->hasOne(StudentRoomAssignment::class, 'bed_id')->whereNull('check_out_at');
    }
}
