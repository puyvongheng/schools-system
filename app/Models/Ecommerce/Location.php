<?php

namespace App\Models\Ecommerce;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Location extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'address',
        'city',
        'state',
        'postal_code',
        'country',
        'status',
    ];

    /**
     * Shops associated with this location
     */
    public function shops()
    {
        return $this->hasMany(Shop::class);
    }
}
