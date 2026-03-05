<?php

namespace App\Models\lms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsBookCopy extends Model
{
    protected $table = 'lms_book_copies';
    protected $fillable = ['book_id', 'location_id', 'barcode', 'status'];

    protected $casts = [
        'book_id' => 'integer',
        'location_id' => 'integer',
        'barcode' => 'string',
        'status' => 'string',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(LmsBook::class, 'book_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(LmsLocation::class, 'location_id');
    }

    public function borrows(): HasMany
    {
        return $this->hasMany(LmsBorrow::class, 'book_copy_id');
    }
}
