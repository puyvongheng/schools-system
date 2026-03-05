<?php

namespace App\Models\ms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;

class MsMessage extends Model
{
    protected $table = 'ms_messages';

    protected $fillable = [
        'conversation_id',
        'sender_id',
        'message',
        'message_type',
    ];

    protected $casts = [
        'conversation_id' => 'integer',
        'sender_id' => 'integer',
        'message' => 'string',
        'message_type' => 'string',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(MsConversation::class, 'conversation_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MsMessageAttachment::class, 'message_id');
    }

    public function reads(): HasMany
    {
        return $this->hasMany(MsMessageRead::class, 'message_id');
    }

    public function isReadBy($userId)
    {
        return $this->reads()->where('user_id', $userId)->exists();
    }
}
