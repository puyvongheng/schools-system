<?php

namespace App\Models;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class Wallet extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'balance',
    ];

    /**
     * 🧍‍♂️ ម្ចាស់កាបូប (Student, Teacher, Seller...)
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 💳 ប្រតិបត្តិការទាំងអស់ដែលទាក់ទងនឹងកាបូបនេះ
     */
    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'user_id', 'user_id');
    }
}
