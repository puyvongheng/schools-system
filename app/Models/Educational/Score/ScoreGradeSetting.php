<?php

namespace App\Models\Educational\Score;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Calendar\AcademicYear;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class ScoreGradeSetting extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['grade', 'min_score', 'max_score', 'grade_point', 'is_passing', 'academic_year_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('grade_setting')
            ->setDescriptionForEvent(fn(string $eventName) => "Grade Setting \"{$this->grade}\" was {$eventName}.");
    }
    use HasFactory;

    protected $table = 'score_grade_settings';

    protected $fillable = [
        'grade',
        'min_score',
        'max_score',
        'grade_point',
        'description',
        'is_passing',
        'academic_year_id',
    ];

    protected $casts = [
        'min_score'   => 'decimal:2',
        'max_score'   => 'decimal:2',
        'grade_point' => 'decimal:2',
        'is_passing'  => 'boolean',
    ];

    // ──────────────────────────── Relationships ────────────────────────────

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    // ──────────────────────────── Scopes ────────────────────────────

    public function scopeForYear($query, int $academicYearId)
    {
        return $query->where('academic_year_id', $academicYearId);
    }

    public function scopePassing($query)
    {
        return $query->where('is_passing', true);
    }

    // ──────────────────────────── Helpers ────────────────────────────

    /**
     * Resolve the grade letter and grade point for a given score and academic year.
     */
    public static function resolveGrade(float $score, int $academicYearId): ?static
    {
        return static::forYear($academicYearId)
            ->where('min_score', '<=', $score)
            ->where('max_score', '>=', $score)
            ->first();
    }

    /**
     * Get all grade settings ordered for a given academic year.
     */
    public static function getForYear(int $academicYearId)
    {
        return static::forYear($academicYearId)
            ->orderByDesc('min_score')
            ->get();
    }
}
