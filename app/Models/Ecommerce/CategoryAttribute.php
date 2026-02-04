<?php

namespace App\Models\Ecommerce;

use Illuminate\Database\Eloquent\Model;

class CategoryAttribute extends Model
{
    protected $fillable = [
        'category_id',
        'attribute_id',
    ];

    public $timestamps = true;
}
