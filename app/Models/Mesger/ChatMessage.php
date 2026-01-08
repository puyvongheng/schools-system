<?php

namespace App\Models\Mesger;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;

class ChatMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'channel_id',
        'sender_id',
        'message_plain',
        'message_encrypted',
        'is_encrypted',
        'message_type',
        'attachment',
        'duration',
        'file_name',
        'file_size',
        'is_read',
        'read_at'
    ];

    public function channel()
    {
        return $this->belongsTo(ChatChannel::class, 'channel_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    // /** FIX 1: Sender with userInformation */
    // public function sender()
    // {
    //     return $this->belongsTo(\App\Models\User::class, 'sender_id')
    //         ->with('userInformation');
    // }

    /** FIX 2: Seen users relationship */
    public function seenUsers()
    {
        return $this->hasMany(ChatMessageSeen::class, 'message_id')
            ->with('user.userInformation');
    }

  
}
