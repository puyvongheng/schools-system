<?php

namespace App\Models\DigitalMarketplace;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DigitalOrderItem extends Model
{
    use HasFactory;

    protected $table = 'digital_marketplace_order_items';

    protected $fillable = [
        'order_id',
        'product_id',
        'price',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(DigitalOrder::class, 'order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(DigitalProduct::class, 'product_id');
    }
}
