<?php

namespace App\Models\Educational\Events;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = [
        'title',
        'description',
        'location',
        'start_time',
        'end_time',
        'qr_token',
        'created_by',
        'is_active',
        'participant_limit',
        'attachment_path',
        'thumbnail_path',
    ];

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function participants()
    {
        return $this->hasMany(EventParticipant::class);
    }
}
