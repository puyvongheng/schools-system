<?php

namespace App\Models\Ecommerce\Products;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Ingredient extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'image'];

    protected $casts = [
        'name' => 'string',
        'image' => 'string',
    ];

    public function products()
    {
        return $this->belongsToMany(Product::class, 'ingredient_product')
                    ->withPivot('quantity');
    }

    public function productVariants()
    {
        return $this->belongsToMany(ProductVariant::class, 'ingredient_variant')
                    ->withPivot('quantity');
    }
}
