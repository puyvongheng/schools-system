<?php

namespace App\Models\ms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;

class MsConversation extends Model
{
    protected $table = 'ms_conversations';

    protected $fillable = [
        'type',
        'name',
        'created_by',
    ];

    protected $casts = [
        'type' => 'string',
        'name' => 'string',
        'created_by' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'ms_conversation_users', 'conversation_id', 'user_id')
                    ->withPivot('joined_at');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(MsMessage::class, 'conversation_id');
    }

    public function lastMessage()
    {
        return $this->hasOne(MsMessage::class, 'conversation_id')->latestOfMany();
    }
}
