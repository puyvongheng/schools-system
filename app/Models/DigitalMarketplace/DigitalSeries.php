<?php

namespace App\Models\DigitalMarketplace;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DigitalSeries extends Model
{
    use HasFactory;

    protected $table = 'digital_marketplace_series';

    protected $fillable = [
        'product_id',
        'title',
        'description',
        'total_episodes',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(DigitalProduct::class, 'product_id');
    }

    public function episodes(): HasMany
    {
        return $this->hasMany(DigitalEpisode::class, 'series_id');
    }
}
