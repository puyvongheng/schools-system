<?php

namespace App\Models\cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;

class CmsPost extends Model
{

    protected $table = 'cms_posts';

    protected $fillable = [
        'title',
        'slug',
        'content',
        'category_id',
        'status',
        'featured_image',
        'is_featured',
        'published_at',
        'user_id',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CmsCategory::class, 'category_id');
    }




    public function images(): HasMany
    {
        return $this->hasMany(CmsPostImage::class, 'post_id')->orderBy('sort_order');
    }

}
