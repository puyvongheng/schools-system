<?php

namespace App\Models\Ecommerce;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Wishlist extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'product_id',
    ];

    /**
     * The user who owns this wishlist item
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The product associated with this wishlist item
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
