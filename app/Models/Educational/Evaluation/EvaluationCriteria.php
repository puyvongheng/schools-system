<?php

namespace App\Models\Educational\Evaluation;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class EvaluationCriteria extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'evaluation_criteria';

    protected $fillable = [
        'category_id',
        'criteria_group_id',
        'code',
        'question',
        'sort_order',
    ];

    protected $casts = [
        'category_id' => 'integer',
        'criteria_group_id' => 'integer',
        'code' => 'string',
        'question' => 'string',
        'sort_order' => 'integer',
    ];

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
        static::saved(fn () => Cache::forget('evaluation_criteria_list'));
        static::deleted(fn () => Cache::forget('evaluation_criteria_list'));
    }

    public static function getCachedList()
    {
        return Cache::rememberForever('evaluation_criteria_list', 864000, function () {
            return self::orderBy('code')->get();
        });
    }

    public function category()
    {
        return $this->belongsTo(EvaluationCategory::class, 'category_id');
    }

    public function group()
    {
        return $this->belongsTo(EvaluationCriteriaGroup::class, 'criteria_group_id');
    }

    public function scores()
    {
        return $this->hasMany(EvaluationScore::class, 'criteria_id');
    }

    public function safeDelete()
    {
        // ❌ check children (បើឯងមាន parent-child system)
        if (method_exists($this, 'children') && $this->children()->exists()) {
            return [
                'status' => false,
                'message' => 'មិនអាចលុបបានទេ ព្រោះមាន children',
            ];
        }

        // ❌ check scores
        if ($this->scores()->exists()) {
            return [
                'status' => false,
                'message' => 'មិនអាចលុបបានទេ ព្រោះមាន scores រួចហើយ',
            ];
        }

        // ✅ delete
        $this->delete();

        return [
            'status' => true,
            'message' => 'លុបជោគជ័យ',
        ];
    }
}
