<?php

namespace App\Models\Ecommerce\Reviews;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Ecommerce\Products\Product;


class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'user_id',
        'rating',
        'comment',
        'status',
    ];

    protected $casts = [
        'product_id' => 'integer',
        'user_id' => 'integer',
        'rating' => 'integer',
        'comment' => 'string',
        'status' => 'string',
    ];

 
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

   
    public function images()
    {
        return $this->hasMany(ReviewImage::class);
    }

    public function replies()
    {
        return $this->hasMany(ReviewReply::class);
    }

    public function likes()
    {
        return $this->hasMany(ReviewLike::class);
    }
}
