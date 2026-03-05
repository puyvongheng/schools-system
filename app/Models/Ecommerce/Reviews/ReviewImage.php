<?php

namespace App\Models\Ecommerce\Reviews;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ReviewImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'review_id',
        'image_path',
    ];

    protected $casts = [
        'review_id' => 'integer',
        'image_path' => 'string',
    ];


    public function review()
    {
        return $this->belongsTo(Review::class);
    }
}
