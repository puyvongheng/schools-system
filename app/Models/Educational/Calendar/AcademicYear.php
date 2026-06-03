<?php

namespace App\Models\Educational\Calendar;

use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\TuitionFee\TuitionFee;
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


    protected $table = 'academic_years';
    protected $fillable = [
        'name',
        'generations',
        'start_date',
        'end_date',
        'status',
    ];

    protected $casts = [
        'name' => 'string',
        'generations' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
        'status' => 'boolean',
    ];



    /**
     * Get the prunable model query.
     */
    public function prunable()
    {
        return static::where('deleted_at', '<=', now()->subDays(30));
    }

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
                'created'  => "academic_year_created|{\"name\":\"{$this->name}\"}",
                'updated'  => "academic_year_updated|{\"name\":\"{$this->name}\"}",
                'deleted'  => "academic_year_deleted|{\"name\":\"{$this->name}\"}",
                'restored' => "academic_year_restored|{\"name\":\"{$this->name}\"}",
                default    => "academic_year_triggered|{\"event\":\"{$eventName}\",\"name\":\"{$this->name}\"}",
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

    public function curriculums()
    {
        return $this->hasMany(\App\Models\Educational\Curriculum\Curriculum::class, 'academic_year_id');
    }

    // ───────────────────────────────────────────────
    // Cache Management
    // ───────────────────────────────────────────────

    protected static function booted()
    {
        static::saving(function ($academicYear) {
            $exists = self::where('generations', $academicYear->generations)
                ->where('id', '!=', $academicYear->id)
                ->exists();
            if ($exists) {
                throw new \Exception("ជំនាន់ទី {$academicYear->generations} មានរួចហើយ មិនអាចបង្កើតស្ទួនបានទេ! ⚠️");
            }
        });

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

    /**
     * Get the cached list of academic years.
     * Centralized cache retrieval to prevent redundant DB queries.
     */
    public static function getCachedList()
    {
        return Cache::remember('academic_years_list', 86400, function () {
            return self::orderBy('generations', 'desc')->get();
        });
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
