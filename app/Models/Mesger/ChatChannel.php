<?php

namespace App\Models\Mesger;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ChatChannel extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_id',
        'school_id',
        'name',
        'avatar',
        'created_by',
        'channel_uuid',
        'type'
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
