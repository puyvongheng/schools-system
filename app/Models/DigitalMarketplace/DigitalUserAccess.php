<?php

namespace App\Models\DigitalMarketplace;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DigitalUserAccess extends Model
{
    use HasFactory;

    protected $table = 'digital_marketplace_user_access';

    protected $fillable = [
        'user_id',
        'product_id',
        'asset_id',
        'access_type',
        'granted_at',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(DigitalProductAsset::class, 'asset_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(DigitalProduct::class, 'product_id');
    }
}
