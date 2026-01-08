<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatChannel extends Model
{
    protected $fillable = [
        'shop_id',
        'school_id',
        'user_one_id',
        'user_two_id',
        'channel_uuid',
        'type',
    ];

    public function participants()
    {
        return $this->hasMany(ChatParticipant::class, 'channel_id');
    }

    public function messages()
    {
        return $this->hasMany(ChatMessage::class, 'channel_id');
    }
}
