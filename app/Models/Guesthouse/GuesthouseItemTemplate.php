<?php

namespace App\Models\Guesthouse;

use Illuminate\Database\Eloquent\Model;

class GuesthouseItemTemplate extends Model
{
    protected $table = 'guesthouse_item_templates';

    protected $fillable = [
        'name',
        'name_kh',
        'description',
        'image_path',
        'default_condition',
        'sort_order'
    ];

    protected $appends = ['image_url'];

    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image_path)
            return null;
        return asset('storage/' . $this->image_path);
    }
}
