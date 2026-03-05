<?php

namespace App\Models\Ecommerce\Products;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id', 
        'sku', 
        'price',
        'stock',
        'image',
        'variant_name'
    ];

    protected $casts = [
        'product_id' => 'integer',
        'sku' => 'string',
        'price' => 'decimal:2',
        'stock' => 'integer',
        'image' => 'string',
        'variant_name' => 'string',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function images()
    {
        return $this->hasMany(ProductVariantImage::class);
    }

    public function stockDetailed()
    {
        return $this->hasOne(Stock::class, 'product_variant_id');
    }


    public function attributeValues()
    {
        return $this->belongsToMany(AttributeValue::class, 'variant_attribute_values');
    }

    public function ingredients()
    {
        return $this->belongsToMany(Ingredient::class, 'ingredient_variant')
                    ->withPivot('quantity');
    }
}
