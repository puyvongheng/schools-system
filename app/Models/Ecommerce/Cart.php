<?php

namespace App\Models\Ecommerce;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Cart extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        // 'session_id',
    ];

    public function items()
    {
        return $this->hasMany(CartItem::class);
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /** Load cart by user OR session */
    public static function getCurrentCart()
    {
        $userId = auth()->id();
        // $sessionId = session()->getId();

        return static::firstOrCreate([
            'user_id' => $userId,
            // 'session_id' => $userId ? null : $sessionId,
        ]);
    }
}
