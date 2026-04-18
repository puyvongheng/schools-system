<?php

namespace App\Models\Ecommerce\Orders;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;



class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'orderNumber',
        'user_id',
        'shop_id',
        'shipping_address_id',
        'order_status_id',
        'totalPrice',
        'subtotal',
        'discount',
        'shipping',
        'tax',
        'total',
        'remarks',
        'payment_flow'
    ];

    protected $casts = [
        'orderNumber' => 'string',
        'user_id' => 'integer',
        'shop_id' => 'integer',
        'shipping_address_id' => 'integer',
        'order_status_id' => 'integer',
        'totalPrice' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'shipping' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
        'remarks' => 'string',
        'payment_flow' => 'string',
    ];


    public function user()
    {
        return $this->belongsTo(User::class);
    }


    public function shippingAddress()
    {
        return $this->belongsTo(ShippingAddress::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }


    public function shipments()
    {
        return $this->hasMany(OrderShipment::class);
    }


    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }


    public function orderStatus()
    {
        return $this->belongsTo(OrderStatus::class, 'order_status_id');
    }

}
