<?php

namespace App\Models\Ecommerce\Orders;

use Illuminate\Database\Eloquent\Model;

class OrderShipment extends Model
{
    protected $fillable = [
        'order_id',
        'shipping_method_id',
        'tracking_number',
        'shipping_status_id',
        'notes',
    ];

    protected $casts = [
        'order_id' => 'integer',
        'shipping_method_id' => 'integer',
        'tracking_number' => 'string',
        'shipping_status_id' => 'integer',
        'notes' => 'string',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function shippingMethod()
    {
        return $this->belongsTo(ShippingMethod::class);
    }

    public function shippingStatus()
    {
        return $this->belongsTo(ShippingStatus::class, 'shipping_status_id');
    }

    public function logs()
    {
        return $this->hasMany(ShipmentStatusLog::class, 'order_shipment_id');
    }
}
