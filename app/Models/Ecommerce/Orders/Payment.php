<?php

namespace App\Models\Ecommerce\Orders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Payment\PaymentMethod;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'amount',
        'status',
        'notes',
        'order_id',
        'payment_method_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'status' => 'string',
        'notes' => 'string',
        'order_id' => 'integer',
        'payment_method_id' => 'integer',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
