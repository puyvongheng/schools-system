<?php

namespace App\Models\Ecommerce;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SubCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'icon',       // ICON KEY

        'description',
    ];

    /**
     * Parent category
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Products under this sub-category
     */
    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
