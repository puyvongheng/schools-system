<?php

namespace App\Models\ms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MsMessageAttachment extends Model
{
    protected $table = 'ms_message_attachments';

    protected $fillable = [
        'message_id',
        'file_path',
        'file_type',
    ];

    protected $casts = [
        'message_id' => 'integer',
        'file_path' => 'string',
        'file_type' => 'string',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(MsMessage::class, 'message_id');
    }
}
