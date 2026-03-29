<?php

namespace App\Models\Ecommerce\Orders;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShippingStatus extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'label',
        'color',
        'icon',
        'sort_order',
        'is_active'
    ];

    protected $casts = [
        'code' => 'string',
        'label' => 'string',
        'color' => 'string',
        'icon' => 'string',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function shipments()
    {
        return $this->hasMany(OrderShipment::class, 'shipping_status_id');
    }

    public function logs()
    {
        return $this->hasMany(ShipmentStatusLog::class, 'shipping_status_id');
    }
}
