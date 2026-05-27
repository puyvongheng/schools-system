<?php

namespace App\Models\Educational\Evaluation;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class EvaluationCriteria extends Model
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'question', 'sort_order', 'category_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('evaluation_criteria')
            ->setDescriptionForEvent(fn (string $eventName) => match ($eventName) {
                'created' => "evaluation_criteria_created|{\"code\":\"{$this->code}\"}",
                'updated' => "evaluation_criteria_updated|{\"code\":\"{$this->code}\"}",
                'deleted' => "evaluation_criteria_deleted|{\"code\":\"{$this->code}\"}",
                default => "evaluation_criteria_triggered|{\"event\":\"{$eventName}\",\"code\":\"{$this->code}\"}",
            });
    }

    protected static function booted()
    {
        static::saved(fn () => \Illuminate\Support\Facades\Cache::forget('evaluation_criteria_list'));
        static::deleted(fn () => \Illuminate\Support\Facades\Cache::forget('evaluation_criteria_list'));
    }

    public static function getCachedList()
    {
        return \Illuminate\Support\Facades\Cache::remember('evaluation_criteria_list', 86400, function () {
            return self::where('is_active', true)->orderBy('code')->get();
        });
    }

    protected $table = 'evaluation_criteria';

    protected $fillable = [
        'category_id',
        'code',
        'question',
        'sort_order',
        'is_active',
    ];

    public function category()
    {
        return $this->belongsTo(EvaluationCategory::class, 'category_id');
    }

    public function scores()
    {
        return $this->hasMany(EvaluationScore::class, 'criteria_id');
    }
}
