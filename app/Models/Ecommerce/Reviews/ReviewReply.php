<?php

namespace App\Models\Ecommerce\Reviews;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ReviewReply extends Model
{
    use HasFactory;

    protected $fillable = [
        'review_id',
        'user_id',
        'reply',
        'is_seller',
    ];
    protected $casts = [
        'review_id' => 'integer',
        'user_id' => 'integer',
        'reply' => 'string',
        'is_seller' => 'boolean',
    ];

    public function review()
    {
        return $this->belongsTo(Review::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
