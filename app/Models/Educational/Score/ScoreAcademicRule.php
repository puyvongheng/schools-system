<?php

namespace App\Models\Educational\Score;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScoreAcademicRule extends Model
{
    use HasFactory;

    protected $table = 'score_academic_rules';

    protected $fillable = [
        'min_passing_score',
        'max_absence_percent',
    ];

    protected $casts = [
        'min_passing_score'    => 'decimal:2',
        'max_absence_percent'  => 'integer',
    ];

    /**
     * Check if a given score is passing according to this rule.
     */
    public function isPassing(float $score): bool
    {
        return $score >= (float) $this->min_passing_score;
    }

    /**
     * Check if attendance rate (%) violates the absence limit.
     * $absencePercent = absence days / total days × 100
     */
    public function isAbsenceExceeded(float $absencePercent): bool
    {
        return $absencePercent > (float) $this->max_absence_percent;
    }

    /**
     * Retrieve the single active rule (singleton pattern).
     */
    public static function getActive(): ?static
    {
        return static::latest()->first();
    }
}
