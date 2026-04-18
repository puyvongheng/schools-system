<?php

namespace App\Models\Educational\Structure;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Curriculum\Curriculum;

use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class MajorDegreeLevel extends Model
{
    use HasFactory;
    use LogsActivity;

    protected static function booted()
    {
        static::saved(fn() => \Illuminate\Support\Facades\Cache::forget('major_degree_levels_list'));
        static::deleted(fn() => \Illuminate\Support\Facades\Cache::forget('major_degree_levels_list'));
    }

    protected $fillable = [
        'major_id',
        'degree_level_id',
        'tuition_fee',
        'duration_years',
        'is_active',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['major_id', 'degree_level_id', 'tuition_fee', 'duration_years', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('majordegreelevel')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created'  => "Major Degree Level was created.",
                'updated'  => "Major Degree Level was updated.",
                'deleted'  => "Major Degree Level was deleted.",
                'restored' => "Major Degree Level was restored.",
                default    => "Major Degree Level triggered {$eventName}.",
            });
    }

    protected $casts = [
        'major_id' => 'integer',
        'degree_level_id' => 'integer',
        'tuition_fee' => 'decimal:2',
        'duration_years' => 'integer',
        'is_active' => 'boolean',
    ];

    public function major()
    {
        return $this->belongsTo(Major::class);
    }
    public function degreeLevel()
    {
        return $this->belongsTo(DegreeLevel::class);
    }
    public function curriculums()
    {
        return $this->hasMany(Curriculum::class);
    }
}
