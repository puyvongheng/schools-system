<?php

namespace App\Models\Educational\Structure;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class DegreeLevel extends Model
{
    use HasFactory, LogsActivity;
    protected $table = 'degree_levels';
    protected $fillable = [
        'code',
        'name',
        'duration_years'
    ];
    protected $casts = [
        'code' => 'string',
        'name' => 'string',
        'duration_years' => 'integer',
    ];


    
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'name', 'duration_years'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('degree_level')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created'  => "degree_level_created|{\"name\":\"{$this->name}\"}",
                'updated'  => "degree_level_updated|{\"name\":\"{$this->name}\"}",
                'deleted'  => "degree_level_deleted|{\"name\":\"{$this->name}\"}",
                default    => "degree_level_triggered|{\"event\":\"{$eventName}\",\"name\":\"{$this->name}\"}",
            });
    }


    public function majors()
    {
        return $this->belongsToMany(Major::class, 'major_degree_levels')->withPivot(['tuition_fee', 'duration_years', 'is_active'])->withTimestamps();
    }

    protected static function booted()
    {
        $clearCache = function () {
            Cache::forget('degree_levels_list');
        };
        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public static function getCachedList()
    {
        return Cache::rememberForever('degree_levels_list', function () {
            return self::select('id', 'name')->get();
        });
    }
}
