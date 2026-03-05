<?php

namespace App\Models\ms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class MsMessageRead extends Model
{
    protected $table = 'ms_message_reads';

    protected $fillable = [
        'message_id',
        'user_id',
        'read_at',
    ];


    public $timestamps = false;

    protected $casts = [
        'message_id' => 'integer',
        'user_id' => 'integer',
        'read_at' => 'datetime',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(MsMessage::class, 'message_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
