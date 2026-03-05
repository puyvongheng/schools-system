<?php

namespace App\Models\Ecommerce\Products;

use Illuminate\Database\Eloquent\Model;

class VariantAttributeValue extends Model
{
    protected $fillable = [
        'product_variant_id',
        'attribute_value_id',
    ];

    protected $casts = [
        'product_variant_id' => 'integer',
        'attribute_value_id' => 'integer',
    ];

    public $timestamps = false;
}
