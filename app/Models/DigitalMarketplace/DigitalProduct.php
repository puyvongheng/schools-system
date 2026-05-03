<?php

namespace App\Models\DigitalMarketplace;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class DigitalProduct extends Model
{
    use HasFactory;

    protected $table = 'digital_marketplace_products';

    protected $fillable = [
        'user_id',
        'store_id',
        'title',
        'slug',
        'description',
        'type',
        'category',
        'child_category',
        'price',
        'is_free',
        'thumbnail',
        'access_type',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(DigitalStore::class, 'store_id');
    }

    public function series(): HasMany
    {
        return $this->hasMany(DigitalSeries::class, 'product_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(DigitalProductAsset::class, 'product_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(DigitalOrderItem::class, 'product_id');
    }

    public function userAccess(): HasMany
    {
        return $this->hasMany(DigitalUserAccess::class, 'product_id');
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->where('slug', $value)
            ->orWhere('id', $value)
            ->firstOrFail();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($product) {
            if (!$product->slug) {
                $product->slug = Str::slug($product->title) . '-' . rand(1000, 9999);
            }
        });
    }
}
