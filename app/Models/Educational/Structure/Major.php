<?php

namespace App\Models\Educational\Structure;

use App\Models\Educational\TuitionFee\TuitionFee;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Major extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $table = 'majors';
    protected $fillable = [
        'code',
        'name',
        'department_id',
    ];
    protected $casts = [
        'code' => 'string',
        'name' => 'string',
        'department_id' => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'department_id', 'duration_years'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('major')
            ->setDescriptionForEvent(fn (string $eventName) => match ($eventName) {
                'created' => "major_created|{\"name\":\"{$this->name}\"}",
                'updated' => "major_updated|{\"name\":\"{$this->name}\"}",
                'deleted' => "major_deleted|{\"name\":\"{$this->name}\"}",
                'restored' => "major_restored|{\"name\":\"{$this->name}\"}",
                default => "major_triggered|{\"event\":\"{$eventName}\",\"name\":\"{$this->name}\"}",
            });
    }

  

    // របៀបទី ១៖ ប្រើ Null Safe Operator (ណែនាំឱ្យប្រើ)
    public function faculty()
    {
        // បើ department ជា null វានឹង return null ភ្លាម មិន Error ទេ
        return $this->department?->faculty();
    }

    // របៀបទី ២៖ បើបងចង់ទាញយកជា Object (Property) តែម្ដង
    public function getFacultyAttribute()
    {
        return $this->department ? $this->department->faculty : null;
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function majorDegreeLevels()
    {
        return $this->hasMany(MajorDegreeLevel::class, 'major_id');
    }

    public function subjects()
    {
        return $this->hasMany(Subject::class);
    }

    /**
     * Get the tuition fees for this major through major degree levels.
     */
    public function tuitionFees()
    {
        return $this->hasManyThrough(TuitionFee::class, MajorDegreeLevel::class, 'major_id', 'major_degree_level_id');
    }

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\FacultyScope);
        $clearCache = function () {
            Cache::forget('majors_with_department');
        };
        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public static function getCachedList()
    {
        $user = auth()->user();
        $cacheKey = 'majors_with_department';
        if ($user && ! $user->can('system.users.bypass_faculty_filter') && $user->faculty_id) {
            $cacheKey .= '_fac_'.$user->faculty_id;
        }

        return Cache::rememberForever($cacheKey, function () {
            return self::with(['department'])->get();
        });
    }

    /**
     * Get Majors where a specific teacher is assigned to any curriculum subjects
     *
     * @param  int  $teacherId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getMyMajor($teacherId)
    {
        return self::whereHas('majorDegreeLevels.curriculums.curriculumSubjects', function ($query) use ($teacherId) {
            $query->where('teacher_id', $teacherId);
        })->with(['department'])->get();
    }

    /**
     * Get Majors formatted for dropdowns, filtered by user role
     */
    public static function getDropdownForUser()
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        if ($user && $user->hasRole(['admin', 'Admin', 'Super-Admin'])) {
            return self::getCachedList();
        }
        $teacherId = $user->teacher->id ?? null;

        return $teacherId ? self::getMyMajor($teacherId) : collect();
    }
}
