<?php

namespace App\Models\Ecommerce;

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
        'time_at' => 'datetime',
    ];

    // Parent shipment
    public function shipment()
    {
        return $this->belongsTo(OrderShipment::class, 'order_shipment_id');
    }

    // Status of this log
    public function shippingStatus()
    {
        return $this->belongsTo(ShippingStatus::class);
    }
}
