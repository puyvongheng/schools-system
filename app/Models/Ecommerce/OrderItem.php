<?php

namespace App\Models\Ecommerce;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_id',
        'quantity',
        'price',
        'subtotal',
        'discount',
        'total',
    ];


    public function order()
    {
        return $this->belongsTo(Order::class);
    }


    public function productVariant()
    {
        return $this->belongsTo(ProductVariant::class);
    }
}
