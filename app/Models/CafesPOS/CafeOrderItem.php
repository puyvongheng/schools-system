<?php

namespace App\Models\CafesPOS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CafeOrderItem extends Model
{
    use HasFactory;

    protected $table = 'cafes_pos_order_items';

    protected $fillable = ['order_id', 'product_id', 'qty', 'price', 'subtotal', 'status'];

    public function order()
    {
        return $this->belongsTo(CafeOrder::class, 'order_id');
    }

    public function product()
    {
        return $this->belongsTo(CafeProduct::class, 'product_id');
    }
}
