<?php

namespace App\Models\Ecommerce\Products;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Ecommerce\Reviews\Review;
use App\Models\Ecommerce\Shop;
use App\Models\Ecommerce\Wishlists\Wishlist;
use App\Models\Ecommerce\Wishlists\Favorite;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'image',
        'gallery',
        'slug',
        'description',
        'price',
        'category_id',
        'product_type',
        'product_metadata',
        'shop_id',
        'sku',
        'salesCount',
        'averageRating',
        'reviewCount'
    ];

    protected $casts = [
        'name' => 'string',
        'image' => 'string',
        'gallery' => 'array',
        'slug' => 'string',
        'description' => 'string',
        'price' => 'decimal:2',
        'category_id' => 'integer',
        'product_type' => 'string',
        'product_metadata' => 'array',
        'shop_id' => 'integer',
        'sku' => 'string',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }




    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }



    public function stock()
    {
        return $this->hasMany(Stock::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function ingredients()
    {
        return $this->belongsToMany(Ingredient::class, 'ingredient_product')
                    ->withPivot('quantity');
    }
}
