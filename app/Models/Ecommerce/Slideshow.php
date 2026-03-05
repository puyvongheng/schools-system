<?php

namespace App\Models\Ecommerce;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class Slideshow extends Model
{
    use HasFactory;

    protected $table = 'slideshows';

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
        return Cache::remember('slideshows_all', 3600, function () {
            // ទាញយកតាមលំដាប់ sort_order
            return self::orderBy('sort_order')->get();
        });
    }

    /**
     * Auto Clear Cache ពេលមានការ Update, Create, ឬ Delete
     */
    protected static function booted()
    {

        // 1. Logic ការពារកុំឱ្យលើស ២០ (Check Limit)
        static::creating(function ($model) {
            // រាប់ចំនួនដែលមានស្រាប់
            if (self::count() >= 20) {
                // បើគ្រប់ ២០ ហើយ ឱ្យវាបោះជា Error ទៅវិញភ្លាម
                throw new \Exception('Can not create more than 20 slides.');
            }
        });

        // 🗑️ Delete image file when record is deleted
        static::deleting(function ($slide) {
            if ($slide->image && Storage::disk('public')->exists($slide->image)) {
                Storage::disk('public')->delete($slide->image);
            }
        });


        $clearCache = function () {
            Cache::forget('slideshows_all');
        };

        // ពេល Save (Create/Update) ឬ Delete វានឹងលុប Cache ចោលភ្លាម
        static::saved($clearCache);
        static::deleted($clearCache);
    }




}
