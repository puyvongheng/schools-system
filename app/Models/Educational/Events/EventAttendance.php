<?php

namespace App\Models\Educational\Events;

use Illuminate\Database\Eloquent\Model;

class EventAttendance extends Model
{
    protected $fillable = [
        'participant_id',
        'check_in_time',
        'check_out_time',
        'latitude',
        'longitude',
        'check_in_photo',
        'qr_code',
    ];

    public function participant()
    {
        return $this->belongsTo(EventParticipant::class, 'participant_id');
    }
}
