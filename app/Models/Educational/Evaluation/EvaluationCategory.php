<?php

namespace App\Models\Educational\Evaluation;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class EvaluationCategory extends Model
{
    use LogsActivity;

    protected $table = 'evaluation_categories';

    protected $fillable = [
        'name',

    ];

    protected $casts = [
        'name' => 'string',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name'])
            ->logOnlyDirty()
            ->useLogName('evaluation_category');
    }

    protected static function booted()
    {
        static::saved(fn () => Cache::forget('evaluation_categories_list'));
        static::deleted(fn () => Cache::forget('evaluation_categories_list'));
    }

    public static function getCachedList()
    {
        return Cache::remember('evaluation_categories_list', 864000, function () {
            return self::with('criteria')->get();
        });
    }

    public function criteria()
    {
        return $this->hasMany(EvaluationCriteria::class, 'category_id');
    }

    public function forms()
    {
        return $this->hasMany(EvaluationForm::class, 'category_id');
    }
}
