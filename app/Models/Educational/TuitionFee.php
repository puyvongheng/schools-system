<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Structure\{Major, DegreeLevel, MajorDegreeLevel};
use App\Models\Educational\Calendar\AcademicYear;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class TuitionFee extends Model
{
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['major_degree_level_id', 'academic_year_id', 'year_level', 'fee_amount', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('tuition_fee')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created' => "Tuition Fee for {$this->majorDegreeLevel?->major?->name} (Year {$this->year_level}) was created.",
                'updated' => "Tuition Fee for {$this->majorDegreeLevel?->major?->name} (Year {$this->year_level}) was updated.",
                'deleted' => "Tuition Fee for {$this->majorDegreeLevel?->major?->name} (Year {$this->year_level}) was deleted.",
                default   => "Tuition Fee for {$this->majorDegreeLevel?->major?->name} triggered {$eventName}.",
            });
    }

    /**
     * The table associated with the model.
     * 
     * @var string
     */
    protected $table = 'tuition_fees';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'major_degree_level_id',
        'academic_year_id',
        'year_level',
        'fee_amount',
        'description',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'major_degree_level_id' => 'integer',
        'academic_year_id' => 'integer',
        'year_level' => 'integer',
        'fee_amount' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Get the major degree level associated with the tuition fee.
     */
    public function majorDegreeLevel()
    {
        return $this->belongsTo(MajorDegreeLevel::class, 'major_degree_level_id');
    }

    /**
     * Get the academic year associated with the tuition fee.
     */
    public function academicYear()
    {
        return $this->belongsTo(\App\Models\Educational\Calendar\AcademicYear::class, 'academic_year_id');
    }

    /**
     * Scope a query to only include active tuition fees.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get associated curriculums for this tuition fee structure.
     * Note: Filter by academic_year_id and year_level should be done manually or via constrained eager loading
     * because Laravel doesn't support multi-column relationships natively in eager load queries.
     */
    public function curriculums()
    {
        return $this->hasMany(\App\Models\Educational\Curriculum\Curriculum::class, 'major_degree_level_id', 'major_degree_level_id');
    }
}
