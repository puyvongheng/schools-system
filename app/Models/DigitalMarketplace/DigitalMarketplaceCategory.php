<?php

namespace App\Models\DigitalMarketplace;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DigitalMarketplaceCategory extends Model
{
    use HasFactory;

    protected $table = 'digital_marketplace_categories';

    protected $fillable = [
        'parent_id',
        'parent_type',
        'name',
        'slug',
        'icon',
        'logo_url',
        'color',
        'order',
        'is_active',
    ];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('order');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($category) {
            if (empty($category->slug)) {
                $slug = Str::slug($category->name);
                $originalSlug = $slug;
                $count = 1;
                
                while (self::where('slug', $slug)->exists()) {
                    $slug = $originalSlug . '-' . $count++;
                }
                
                $category->slug = $slug;
            }
        });
    }
}
