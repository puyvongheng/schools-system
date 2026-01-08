<?php

namespace App\Models\Mesger;

use Illuminate\Database\Eloquent\Model;

class ChatMessageSeen extends Model
{
    protected $table = 'chat_message_seen';

    protected $fillable = [
        'message_id',
        'user_id',
        'seen_at',
    ];

    public $timestamps = false;  // because your table does NOT have created_at, updated_at

    // Message relationship
    public function message()
    {
        return $this->belongsTo(ChatMessage::class, 'message_id');
    }

    // User who saw this message
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }
}
