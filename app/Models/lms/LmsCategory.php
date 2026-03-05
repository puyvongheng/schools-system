<?php

namespace App\Models\lms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsCategory extends Model
{
    protected $table = 'lms_categories';
    protected $fillable = ['name', 'description'];

    protected $casts = [
        'name' => 'string',
        'description' => 'string',
    ];

    public function books(): HasMany
    {
        return $this->hasMany(LmsBook::class, 'category_id');
    }
}
