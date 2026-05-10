<?php

namespace App\Models\Ecommerce;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class Slideshow extends Model
{
    use HasFactory;

    protected $table = 'shop_slideshows';

    protected $fillable = [
        'image',
        'link',
        'sort_order'
    ];

    protected $casts = [
        'image' => 'string',
        'link' => 'string',
        'sort_order' => 'integer',
    ];

    /**
     * Logic ទាញទិន្នន័យទាំងអស់ និងដាក់ Cache
     * ឈ្មោះ Cache Key គឺ 'shop_slideshows_all'
     */
    public static function getSlides()
    {
        return Cache::rememberForever('shop_slideshows_all', function () {
            // ទាញយកតាមលំដាប់ sort_order
            return self::orderBy('sort_order')->get();
        });
    }

    /**
     * Get Slides for Public (Homepage) with full URLs and Caching
     */
    public static function getPublicSlides()
    {
        return Cache::rememberForever('public_welcome_slideshows', function () {
            return self::getSlides()->map(function ($slide) {
                return [
                    'id'    => $slide->id,
                    'image' => asset('storage/' . $slide->image),
                    'link'  => $slide->link,
                ];
            });
        });
    }

    /**
     * Clear all related caches
     */
    public static function clearCache()
    {
        Cache::forget('shop_slideshows_all');
        Cache::forget('public_welcome_slideshows');
    }

    /**
     * Auto Clear Cache ពេលមានការ Update, Create, ឬ Delete
     */
    protected static function booted()
    {
        // 1. Logic ការពារកុំឱ្យលើស ២០ (Check Limit)
        static::creating(function ($model) {
            if (self::count() >= 20) {
                throw new \Exception('Can not create more than 20 slides.');
            }
        });

        // 🗑️ Delete image file when record is deleted
        static::deleting(function ($slide) {
            if ($slide->image && Storage::disk('public')->exists($slide->image)) {
                Storage::disk('public')->delete($slide->image);
            }
        });

        // 🗑️ Clear Cache when data changes
        static::saved(fn () => self::clearCache());
        static::deleted(fn () => self::clearCache());
    }




}
