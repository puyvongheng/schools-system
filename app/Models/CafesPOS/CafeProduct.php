<?php

namespace App\Models\CafesPOS;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CafeProduct extends Model
{
    use HasFactory;

    protected $table = 'cafes_pos_products';

    protected $fillable = [
        'category_id',
        'name',
        'price',
        'unit_name',
        'subunit_name',
        'conversion_factor',
        'image',
        'is_available'
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'conversion_factor' => 'decimal:2',
    ];

    public function category()
    {
        return $this->belongsTo(CafeCategory::class, 'category_id');
    }

    public function tags()
    {
        return $this->belongsToMany(CafeTag::class, 'cafes_pos_product_tag', 'product_id', 'tag_id');
    }

    public function stock()
    {
        return $this->hasOne(CafeStock::class, 'product_id');
    }

    public function batches()
    {
        return $this->hasMany(CafeProductBatch::class, 'product_id');
    }

    public function ingredients()
    {
        return $this->hasMany(CafeProductIngredient::class, 'product_id');
    }

    public function orderItems()
    {
        return $this->hasMany(CafeOrderItem::class, 'product_id');
    }
}
