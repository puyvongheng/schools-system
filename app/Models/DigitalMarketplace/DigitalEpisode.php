<?php

namespace App\Models\DigitalMarketplace;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DigitalEpisode extends Model
{
    use HasFactory;

    protected $table = 'digital_marketplace_episodes';

    protected $fillable = [
        'series_id',
        'episode_number',
        'title',
        'video_url',
        'duration',
        'is_free',
    ];

    public function series(): BelongsTo
    {
        return $this->belongsTo(DigitalSeries::class, 'series_id');
    }
}
