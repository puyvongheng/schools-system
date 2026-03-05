<?php

namespace App\Models\Ecommerce\Products;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Stock extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_variant_id',
        'product_id',
        'quantity',
        'cost_price',
        'wholesale_price',
        'retail_price',
        'currency_id',
    ];

    protected $casts = [
        'product_variant_id' => 'integer',
        'product_id' => 'integer',
        'quantity' => 'integer',
        'cost_price' => 'decimal:2',
        'wholesale_price' => 'decimal:2',
        'retail_price' => 'decimal:2',
        'currency_id' => 'integer',
    ];


    public function productVariant()
    {
        return $this->belongsTo(ProductVariant::class);
    }


    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
