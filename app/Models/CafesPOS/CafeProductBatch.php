<?php

namespace App\Models\CafesPOS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CafeProductBatch extends Model
{
    use HasFactory;

    protected $table = 'cafes_pos_product_batches';

    protected $fillable = [
        'product_id',
        'supplier_name',
        'purchase_date',
        'expiry_date',
        'cost_price',
        'selling_price',
        'qty_units',
        'qty_subunits',
        'notes'
    ];

    public function product()
    {
        return $this->belongsTo(CafeProduct::class, 'product_id');
    }
}
