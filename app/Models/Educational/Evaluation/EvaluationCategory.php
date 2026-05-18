<?php

namespace App\Models\Educational\Evaluation;

use Illuminate\Database\Eloquent\Model;

class EvaluationCategory extends Model
{

    protected static function booted()
    {
        static::saved(fn() => \Illuminate\Support\Facades\Cache::forget('evaluation_categories_list'));
        static::deleted(fn() => \Illuminate\Support\Facades\Cache::forget('evaluation_categories_list'));
    }

    public static function getCachedList()
    {
        return \Illuminate\Support\Facades\Cache::remember('evaluation_categories_list', 86400, function () {
            return self::with('criteria')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();
        });
    }

    protected $fillable = [
        'name',
        'description',
        'sort_order',
        'is_active',
    ];

    public function criteria()
    {
        return $this->hasMany(EvaluationCriteria::class, 'category_id')->orderBy('sort_order');
    }
}
