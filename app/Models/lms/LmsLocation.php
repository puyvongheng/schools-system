<?php

namespace App\Models\lms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsLocation extends Model
{
    protected $table = 'lms_locations';
    protected $fillable = ['room', 'shelf', 'floor'];

    protected $casts = [
        'room' => 'string',
        'shelf' => 'string',
        'floor' => 'string',
    ];

    public function copies(): HasMany
    {
        return $this->hasMany(LmsBookCopy::class, 'location_id');
    }
}
