<?php

namespace App\Models\Educational\Calendar;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Semester extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $table = 'academic_semesters';

    protected $fillable = [
        'name',
        'academic_year_id',
        'start_date',
        'end_date',
        'status',
    ];

    protected $casts = [
        'name' => 'integer',
        'academic_year_id' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
        'status' => 'boolean',
    ];


    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'academic_year_id', 'start_date', 'end_date', 'status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('semester')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created' => "semester_created|{\"name\":\"{$this->name}\"}",
                'updated' => "semester_updated|{\"name\":\"{$this->name}\"}",
                'deleted' => "semester_deleted|{\"name\":\"{$this->name}\"}",
                'restored' => "semester_restored|{\"name\":\"{$this->name}\"}",
                default => "semester_triggered|{\"event\":\"{$eventName}\",\"name\":\"{$this->name}\"}",
            });
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }


    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function curriculums()
    {
        return $this->hasMany(\App\Models\Educational\Curriculum\Curriculum::class, 'semester_id');
    }

    /**
     * The "booted" method of the model.
     * Automatically clear cache when a semester is created, updated, deleted or restored.
     */
    protected static function booted()
    {
        $clearCache = function ($semester) {
            Cache::forget('semesters_list_all');
            Cache::forget('semesters_list_' . $semester->academic_year_id);
        };

        static::saved($clearCache);
        static::deleted($clearCache);
        static::restored($clearCache);
    }

    /**
     * Get the cached list of semesters.
     * Optionally filter by academic_year_id.
     */
    public static function getCachedList($academicYearId = null)
    {
        $cacheKey = 'semesters_list_' . ($academicYearId ?? 'all');

        return Cache::remember($cacheKey, 86400, function () use ($academicYearId) {
            if ($academicYearId) {
                return self::where('academic_year_id', $academicYearId)->get();
            }

            return self::all();
        });
    }

    /**
     * Scope for advanced semester filtering and sorting.
     */
    public function scopeFilter($query, array $filters)
    {
        return $query->where(function ($q) use ($filters) {
            if (!empty($filters['search'])) {
                $search = $filters['search'];
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('academicYear', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    });
            }
        })

            ->when($filters['academic_year_id'] ?? null, function ($q, $yearId) {
                $q->where('academic_year_id', $yearId);
            })

            ->when($filters['sort_field'] ?? null, function ($q, $field) use ($filters) {
                $allowedSorts = ['id', 'name', 'academic_year_id', 'start_date', 'end_date', 'created_at', 'status'];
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
