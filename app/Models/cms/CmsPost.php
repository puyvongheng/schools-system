<?php

namespace App\Models\cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;

use RalphJSmit\Laravel\SEO\Support\HasSEO;

class CmsPost extends Model
{
    use HasSEO;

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

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(CmsCategory::class, 'cms_category_post', 'post_id', 'category_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(CmsTag::class, 'cms_post_tag', 'post_id', 'tag_id');
    }


    public function images(): HasMany
    {
        return $this->hasMany(CmsPostImage::class, 'post_id')->orderBy('sort_order');
    }

    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'cms_post_likes', 'post_id', 'user_id')->withTimestamps();
    }

    public function isLikedBy(?User $user): bool
    {
        if (!$user)
            return false;
        return $this->likes()->where('user_id', $user->id)->exists();
    }
}
