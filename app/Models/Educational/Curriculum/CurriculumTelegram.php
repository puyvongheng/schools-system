<?php

namespace App\Models\Educational\Curriculum;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CurriculumTelegram extends Model
{
    use HasFactory;

    protected $fillable = [
        'curriculum_id',
        'chat_id',
        'thread_id',
        'type',
        'group_name',
        'invite_link',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function curriculum()
    {
        return $this->belongsTo(Curriculum::class);
    }
}
