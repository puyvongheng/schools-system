<?php

namespace App\Models\DigitalMarketplace;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class DigitalStore extends Model
{
    use HasFactory;

    protected $table = 'digital_marketplace_stores';

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'description',
        'logo',
        'banner',
        'brand_color',
        'is_official',
        'status',
    ];

    protected $appends = ['logo_url', 'banner_url'];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($store) {
            if (empty($store->slug)) {
                $store->slug = Str::slug($store->name) . '-' . uniqid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(DigitalProduct::class, 'store_id');
    }

    public function getLogoUrlAttribute()
    {
        return $this->logo ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->logo) : null;
    }

    public function getBannerUrlAttribute()
    {
        return $this->banner ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->banner) : null;
    }
}
