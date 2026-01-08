<?php

namespace App\Models\Ecommerce;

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

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
