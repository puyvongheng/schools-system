<?php

namespace App\Models\UserInformation;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

enum TelegramChatType: string
{
    case Person = 'person';
    case Group = 'group';
    case Supergroup = 'supergroup';
    case Channel = 'channel';
}


class TelegramChat extends Model
{
    use HasFactory;

    protected $table = 'telegram_chats';

    protected $fillable = [
        'id',
        'chat_id',
        'title',
        'photo_url',
        'type',
        'is_active',
    ];
    protected $casts = [
        'is_active' => 'boolean',
        'type' => TelegramChatType::class,
    ];

    public function userInformation()
    {
        return $this->hasMany(UserInformation::class, 'telegram_chat_id');
    }

    public function curriculums()
    {
        return $this->hasMany(\App\Models\Educational\Curriculum\Curriculum::class, 'telegram_chat_id');
    }
}
