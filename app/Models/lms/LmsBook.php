<?php

namespace App\Models\lms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsBook extends Model
{
    protected $table = 'lms_books';
    protected $fillable = ['title', 'author', 'isbn', 'category_id', 'description', 'cover_image'];

    protected $casts = [
        'title' => 'string',
        'author' => 'string',
        'isbn' => 'string',
        'category_id' => 'integer',
        'description' => 'string',
        'cover_image' => 'string',
    ];


    public function category(): BelongsTo
    {
        return $this->belongsTo(LmsCategory::class, 'category_id');
    }

    public function copies(): HasMany
    {
        return $this->hasMany(LmsBookCopy::class, 'book_id');
    }
}
