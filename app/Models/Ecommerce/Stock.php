<?php

namespace App\Models\Ecommerce;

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

    /**
     * Relation to ProductVariant
     */
    public function productVariant()
    {
        return $this->belongsTo(ProductVariant::class);
    }

    /**
     * Relation to Product
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Relation to Currency
     */
    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }
}
