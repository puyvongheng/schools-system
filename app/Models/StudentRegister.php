<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;



class StudentRegister extends Model
{
     use HasFactory;

    protected $fillable = [
        'first_name',
        'last_name',
        'first_name_en',
        'last_name_en',
        'major_name',

         // Telegram fields
        'telegram_id',
        'telegram_username',
        'telegram_first_name',
        'telegram_last_name',
        'telegram_lang',
        
    ];


    public function user()
    {
        return $this->belongsTo(User::class, 'user_id'); // user_id is in student_registers
    }
}
