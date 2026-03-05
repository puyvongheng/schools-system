<?php

namespace App\Models\Ecommerce\Products;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class StockLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_variant_id',
        'user_id',
        'type',
        'quantity',
        'old_stock',
        'new_stock',
        'reason',
    ];

    protected $casts = [
        'product_variant_id' => 'integer',
        'user_id' => 'integer',
        'type' => 'string',
        'quantity' => 'integer',
        'old_stock' => 'integer',
        'new_stock' => 'integer',
        'reason' => 'string',
    ];

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}
