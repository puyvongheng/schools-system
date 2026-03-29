<?php

namespace App\Models\Ecommerce\Orders;

use Illuminate\Database\Eloquent\Model;

class OrderStatus extends Model
{
    protected $fillable = [
        'key',
        'label',
        'color',
        'icon',
        'order'
    ];

    protected $casts = [
        'key' => 'string',
        'label' => 'string',
        'color' => 'string',
        'icon' => 'string',
        'order' => 'integer',
    ];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
