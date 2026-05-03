<?php

namespace App\Models\DigitalMarketplace;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DigitalProductAsset extends Model
{
    use HasFactory;

    protected $table = 'digital_marketplace_product_assets';

    protected $fillable = [
        'product_id',
        'title',
        'file_type',
        'file_url',
        'file_size',
        'status',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(DigitalProduct::class, 'product_id');
    }
}
