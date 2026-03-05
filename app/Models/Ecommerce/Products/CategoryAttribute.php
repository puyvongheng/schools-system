<?php

namespace App\Models\Ecommerce\Products;

use Illuminate\Database\Eloquent\Model;

class CategoryAttribute extends Model
{
    protected $fillable = [
        'category_id',
        'attribute_id',
    ];

    protected $casts = [
        'category_id' => 'integer',
        'attribute_id' => 'integer',
    ];

    public $timestamps = true;
}
