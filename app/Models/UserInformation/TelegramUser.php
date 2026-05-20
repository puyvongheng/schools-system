<?php

namespace App\Models\UserInformation;

use Illuminate\Database\Eloquent\Model;

class TelegramUser extends Model
{
    protected $table = 'users_telegram';

    protected $fillable = [
        'telegram_id',
        'user_id',
        'user_information_id',
        'username',
        'first_name',
        'last_name',
        'photo_url',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function userInformation()
    {
        return $this->belongsTo(UserInformation::class, 'user_information_id');
    }
}
