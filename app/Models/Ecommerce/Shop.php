<?php

namespace App\Models\Ecommerce;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Shop extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'location_id', 'name', 'slug', 'description', 'logo', 'banner', 'status'];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function brand()
    {
        return $this->belongsTo(\App\Models\Ecommerce\Brand::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
}
