<?php

namespace App\Models\Ecommerce;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductReferral extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'user_id',
        'referral_code',
        'commission_rate',
        'shop_id',
    ];

    /**
     * The product that is referred
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * The user who referred
     */
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /**
     * The shop associated with the referral
     */
    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }
}
