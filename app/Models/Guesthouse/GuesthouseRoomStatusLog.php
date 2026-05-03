<?php

namespace App\Models\Guesthouse;

use Illuminate\Database\Eloquent\Model;

class GuesthouseRoomStatusLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'room_id',
        'old_status',
        'new_status',
        'changed_at',
    ];

    protected $casts = [
        'changed_at' => 'datetime',
    ];

    public function room()
    {
        return $this->belongsTo(GuesthouseRoom::class, 'room_id');
    }
}
