<?php

namespace App\Models\Ecommerce;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ShippingAddress extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'phone',
        'address_line1',
        'address_line2',
        'city',
        'state',
        'postal_code',
        'country',
        'is_default', // <-- Add this


    ];

    protected $casts = [
        'is_default' => 'boolean',   // <-- Ensure true/false when returned as JSON
    ];


    public static function defaultFor($userId)
    {
        return static::where('user_id', $userId)
            ->where('is_default', true)
            ->first();
    }

    protected static function booted()
    {
        static::saving(function ($address) {
            if ($address->is_default) {
                // Clear old default addresses for this user
                static::where('user_id', $address->user_id)
                    ->where('id', '!=', $address->id)
                    ->update(['is_default' => false]);
            }
        });
    }


    /**
     * The user who owns this shipping address
     */
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /**
     * Orders associated with this shipping address
     */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
