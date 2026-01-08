<?php

namespace App\Models\Ecommerce;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ShopSlideshow extends Model
{
    use HasFactory;

    protected $table = 'shop_slideshows';

    protected $fillable = [
        // 'feature_id',
        'image',
        'link',
        'sort_order'
    ];

    // public function feature()
    // {
    //     return $this->belongsTo(ShopWebFeature::class, 'feature_id');
    // }
}
