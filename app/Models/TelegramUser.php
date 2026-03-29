<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TelegramUser extends Model
{
    protected $fillable = [
        'telegram_id',
        'user_id',
        'username',
        'first_name',
        'last_name',
        'photo_url',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}
