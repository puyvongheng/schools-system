<?php

namespace App\Models\Educational\Events;

use Illuminate\Database\Eloquent\Model;

class EventParticipant extends Model
{
    protected $fillable = [
        'event_id',
        'user_id',
        'name',
        'gender',
        'phone',
        'organization',
        'type',
        'status',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function attendance()
    {
        return $this->hasOne(EventAttendance::class, 'participant_id');
    }
}
