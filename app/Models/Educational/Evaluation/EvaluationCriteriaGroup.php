<?php

namespace App\Models\Educational\Evaluation;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class EvaluationCriteriaGroup extends Model
{
    use HasFactory;

    protected $table = 'evaluation_criteria_groups';

    protected $fillable = [
        'name',
    ];

    protected static function booted()
    {
        static::saved(fn () => Cache::forget('evaluation_criteria_groups_list'));
        static::deleted(fn () => Cache::forget('evaluation_criteria_groups_list'));
    }

    public static function getCachedList()
    {
        return Cache::remember('evaluation_criteria_groups_list', 864000, function () {
            return self::orderBy('id')->get();
        });
    }

    public function criteria()
    {
        return $this->hasMany(EvaluationCriteria::class, 'criteria_group_id');
    }
}
