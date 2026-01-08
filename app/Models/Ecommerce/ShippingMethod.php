<?php

namespace App\Models\Ecommerce;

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

    /**
     * Orders that use this shipping method
     */
    public function orderShipments()
    {
        return $this->hasMany(OrderShipment::class);
    }
}
