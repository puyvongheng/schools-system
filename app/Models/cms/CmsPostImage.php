<?php

namespace App\Models\cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsPostImage extends Model
{
    protected $table = 'cms_post_images';

    protected $fillable = [
        'post_id',
        'image_path',
        'sort_order',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(CmsPost::class, 'post_id');
    }
}
