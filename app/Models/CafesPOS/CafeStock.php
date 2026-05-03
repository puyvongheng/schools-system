<?php

namespace App\Models\CafesPOS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CafeStock extends Model
{
    use HasFactory;

    protected $table = 'cafes_pos_stock';

    protected $fillable = ['product_id', 'qty', 'cost_price', 'selling_price'];

    public function product()
    {
        return $this->belongsTo(CafeProduct::class, 'product_id');
    }
}
