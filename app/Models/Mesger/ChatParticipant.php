<?php

namespace App\Models\Mesger;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;

class ChatParticipant extends Model
{
    use HasFactory;

    protected $table = 'chat_participants';

    protected $fillable = [
        'channel_id',
        'user_id',
        'role',
        'joined_at',
        'left_at'
    ];

    /**
     * The chat channel this participant belongs to.
     */
    public function channel()
    {
        return $this->belongsTo(ChatChannel::class, 'channel_id');
    }

    /**
     * The user who is a participant in this channel.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
