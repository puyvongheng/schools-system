<?php

namespace App\Models\Ecommerce\Products;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class StockLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'stockable_id',
        'stockable_type',
        'product_variant_id', // Kept for backward compatibility
        'user_id',
        'type',
        'quantity',
        'old_stock',
        'new_stock',
        'reason',
    ];

    protected $casts = [
        'stockable_id' => 'integer',
        'stockable_type' => 'string',
        'product_variant_id' => 'integer',
        'user_id' => 'integer',
        'type' => 'string',
        'quantity' => 'integer',
        'old_stock' => 'integer',
        'new_stock' => 'integer',
        'reason' => 'string',
    ];

    public function stockable()
    {
        return $this->morphTo();
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}
