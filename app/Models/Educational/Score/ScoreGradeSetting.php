<?php

namespace App\Models\Educational\Score;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class ScoreGradeSetting extends Model
{
    use LogsActivity;

    protected $table = 'score_grade_settings';
    protected $fillable = [
        'grade',
        'min_score',
        'max_score',
        'grade_point',
        'description',
        'is_passing',
    ];
    protected $casts = [
        'grade'       => 'string',
        'min_score'   => 'decimal:2',
        'max_score'   => 'decimal:2',
        'grade_point' => 'decimal:2',
        'is_passing'  => 'boolean',
    ];


    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['grade', 'min_score', 'max_score', 'grade_point', 'is_passing'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('grade_setting')
            ->setDescriptionForEvent(fn(string $eventName) => "Grade Setting \"{$this->grade}\" was {$eventName}.");
    }
    use HasFactory;


    // ──────────────────────────── Scopes ────────────────────────────

    public function scopeForYear($query, ?int $academicYearId = null)
    {
        return $query; // No-op: academic_year_id has been removed
    }

    public function scopePassing($query)
    {
        return $query->where('is_passing', true);
    }

    // ──────────────────────────── Helpers ────────────────────────────

    /**
     * Resolve the grade letter and grade point for a given score.
     */
    public static function resolveGrade(float $score, ?int $academicYearId = null): ?static
    {
        return static::where('min_score', '<=', $score)
            ->where('max_score', '>=', $score)
            ->first();
    }

    /**
     * Get all grade settings ordered.
     */
    public static function getForYear(?int $academicYearId = null)
    {
        return static::orderByDesc('min_score')
            ->get();
    }
}
