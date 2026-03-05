<?php

namespace App\Models\Ecommerce\Products;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Attribute extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'shop_id',
    ];

    protected $casts = [
        'name' => 'string',
        'shop_id' => 'integer',
    ];




    public function values()
    {
        return $this->hasMany(AttributeValue::class);
    }

    public function categories()
    {
        return $this->belongsToMany(
            Category::class,
            'category_attributes'
        );
    }
}
