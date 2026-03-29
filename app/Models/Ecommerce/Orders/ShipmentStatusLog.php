<?php

namespace App\Models\Ecommerce\Orders;

use Illuminate\Database\Eloquent\Model;

class ShipmentStatusLog extends Model
{
    protected $fillable = [
        'order_shipment_id',
        'shipping_status_id',
        'message',
        'location',
        'title',
        'description',
        'time_at'
    ];

    protected $casts = [
        'order_shipment_id' => 'integer',
        'shipping_status_id' => 'integer',
        'message' => 'string',
        'location' => 'string',
        'title' => 'string',
        'description' => 'string',
        'time_at' => 'datetime',
    ];

    public function shipment()
    {
        return $this->belongsTo(OrderShipment::class, 'order_shipment_id');
    }

    public function shippingStatus()
    {
        return $this->belongsTo(ShippingStatus::class);
    }
}
