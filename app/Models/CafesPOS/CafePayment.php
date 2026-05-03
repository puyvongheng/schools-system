<?php

namespace App\Models\CafesPOS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CafePayment extends Model
{
    use HasFactory;

    protected $table = 'cafes_pos_payments';

    protected $fillable = ['order_id', 'method', 'amount', 'paid_at'];

    public function order()
    {
        return $this->belongsTo(CafeOrder::class, 'order_id');
    }
}
