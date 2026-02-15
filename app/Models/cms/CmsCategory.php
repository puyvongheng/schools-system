<?php

namespace App\Models\cms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CmsCategory extends Model
{
    protected $table = 'cms_categories';

    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(CmsPost::class, 'cms_category_post', 'category_id', 'post_id');
    }
}
