<?php

namespace App\Models\Ecommerce\Orders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ShippingMethod extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'price',
        'status',
    ];

    protected $casts = [
        'name' => 'string',
        'price' => 'decimal:2',
        'status' => 'boolean',
    ];

   
    public function orderShipments()
    {
        return $this->hasMany(OrderShipment::class);
    }
}
