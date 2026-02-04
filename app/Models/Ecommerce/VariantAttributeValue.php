<?php

namespace App\Models\Ecommerce;

use Illuminate\Database\Eloquent\Model;

class VariantAttributeValue extends Model
{
    protected $fillable = [
        'product_variant_id',
        'attribute_value_id',
    ];

    public $timestamps = false;
}
