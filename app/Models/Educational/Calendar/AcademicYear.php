<?php

namespace App\Models\Educational\Calendar;

use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\TuitionFee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Prunable;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class AcademicYear extends Model
{
    use HasFactory, SoftDeletes, Prunable, LogsActivity;

    /**
     * Get the prunable model query.
     */
    public function prunable()
    {
        return static::where('deleted_at', '<=', now()->subDays(30));
    }

    protected $fillable = [
        'name',
        'generations',
        'start_date',
        'end_date',
        'status',
    ];

    protected $casts = [
        'name'       => 'string',
        'generations'=> 'integer',
        'start_date' => 'date',
        'end_date'   => 'date',
        'status'     => 'boolean',
    ];

    // ───────────────────────────────────────────────
    // Spatie Activity Log Configuration
    // ───────────────────────────────────────────────

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'generations', 'start_date', 'end_date', 'status'])
            ->logOnlyDirty()           // only log changed fields on update
            ->dontSubmitEmptyLogs()    // skip logging if nothing changed
            ->useLogName('academic_year')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created'  => "Academic Year \"{$this->name}\" was created.",
                'updated'  => "Academic Year \"{$this->name}\" was updated.",
                'deleted'  => "Academic Year \"{$this->name}\" was moved to trash.",
                'restored' => "Academic Year \"{$this->name}\" was restored.",
                default    => "Academic Year \"{$this->name}\" triggered {$eventName}.",
            });
    }

    // ───────────────────────────────────────────────
    // Scopes & Helpers
    // ───────────────────────────────────────────────

    public static function currentYear()
    {
        return self::where('start_date', '<=', now())->where('end_date', '>=', now())->first();
    }

    // ───────────────────────────────────────────────
    // Relationships
    // ───────────────────────────────────────────────

    public function semesters()
    {
        return $this->hasMany(Semester::class);
    }

    public function lastSemester()
    {
        return $this->hasOne(Semester::class)
            ->orderByRaw('end_date IS NULL, end_date DESC, id DESC');
    }

    /**
     * Get the tuition fees for this academic year.
     */
    public function tuitionFees()
    {
        return $this->hasMany(TuitionFee::class, 'academic_year_id');
    }

    // ───────────────────────────────────────────────
    // Cache Management
    // ───────────────────────────────────────────────

    protected static function booted()
    {
        static::saved(function ($academicYear) {
            self::clearCache($academicYear->id);
        });
        static::deleted(function ($academicYear) {
            self::clearCache($academicYear->id);
        });
        static::restored(function ($academicYear) {
            self::clearCache($academicYear->id);
        });
    }

    public static function clearCache(int $id): void
    {
        Cache::forget("academic_year_{$id}");
        Cache::forget("academic_years_list");
    }

    // ───────────────────────────────────────────────
    // Query Scope: Filter & Sort
    // ───────────────────────────────────────────────

    public function scopeFilter($query, array $filters)
    {
        return $query->where(function ($q) use ($filters) {
            if (!empty($filters['search'])) {
                $search = $filters['search'];
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('generations', 'like', "%{$search}%");
            }
        })->when($filters['sort_field'] ?? null, function ($q, $field) use ($filters) {
            $allowedSorts = ['name', 'generations', 'start_date', 'end_date', 'created_at', 'status'];
            $order = ($filters['sort_order'] ?? 'descend') === 'ascend' ? 'asc' : 'desc';

            if (in_array($field, $allowedSorts)) {
                $q->orderBy($field, $order);
            } else {
                $q->orderBy('created_at', 'desc');
            }
        }, function ($q) {
            $q->orderBy('created_at', 'desc');
        });
    }
}
