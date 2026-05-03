<?php

namespace App\Models\Educational\Score;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use App\Models\Educational\Calendar\AcademicYear;

class ScoreAcademicRule extends Model
{
    use LogsActivity, HasFactory;

    protected $table = 'score_academic_rules';

    protected $fillable = [
        'academic_year_id',
        'min_passing_score',
        'max_absence_percent',
    ];

    protected $casts = [
        'min_passing_score'    => 'decimal:2',
        'max_absence_percent'  => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['min_passing_score', 'max_absence_percent', 'academic_year_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('academic_rule')
            ->setDescriptionForEvent(fn(string $eventName) => "Academic Rule was {$eventName}.");
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * Check if a given score is passing according to this rule.
     */
    public function isPassing(float $score): bool
    {
        return $score >= (float) $this->min_passing_score;
    }

    /**
     * Check if attendance rate (%) violates the absence limit.
     */
    public function isAbsenceExceeded(float $absencePercent): bool
    {
        return $absencePercent > (float) $this->max_absence_percent;
    }

    /**
     * Retrieve the active rule for a specific academic year.
     */
    public static function getActive(?int $academicYearId = null): ?static
    {
        if ($academicYearId) {
            return static::where('academic_year_id', $academicYearId)->latest()->first() ?? static::latest()->first();
        }
        return static::latest()->first();
    }
}
