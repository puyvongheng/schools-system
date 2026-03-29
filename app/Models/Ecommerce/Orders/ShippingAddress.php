<?php

namespace App\Models\Ecommerce\Orders;

use App\Models\User;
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
        'is_default',


    ];

    protected $casts = [
        'user_id' => 'integer',
        'name' => 'string',
        'phone' => 'string',
        'address_line1' => 'string',
        'address_line2' => 'string',
        'city' => 'string',
        'state' => 'string',
        'postal_code' => 'string',
        'country' => 'string',
        'is_default' => 'boolean',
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



    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
