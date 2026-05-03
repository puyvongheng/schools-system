<?php

namespace App\Models\CafesPOS;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CafeOrder extends Model
{
    use HasFactory;

    protected $table = 'cafes_pos_orders';

    protected $fillable = [
        'table_id',
        'user_id',
        'order_type',
        'status',
        'subtotal',
        'tax',
        'discount',
        'total'
    ];

    public function table()
    {
        return $this->belongsTo(CafeTable::class, 'table_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(CafeOrderItem::class, 'order_id');
    }

    public function payments()
    {
        return $this->hasMany(CafePayment::class, 'order_id');
    }
}
