<?php

namespace App\Models\Ecommerce\Orders;

use App\Models\Ecommerce\Products\ProductVariant;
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
        'custom_options',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'product_id' => 'integer',
        'product_variant_id' => 'integer',
        'quantity' => 'integer',
        'price' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'custom_options' => 'array',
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
