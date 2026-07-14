<?php

namespace App\Models\Educational\Structure;

use App\Models\Scopes\FacultyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Faculty extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $table = 'faculties';

    protected $fillable = [
        'name',
    ];

    protected $casts = [
        'name' => 'string',
    ];

    protected static function booted()
    {
        // static::addGlobalScope(new FacultyScope);
        $clearCache = function () {
            Cache::forget('faculties_list');
            \App\Services\CacheHelper::clearKeys('dashboard_data_keys');
        };
        static::saved($clearCache);
        static::deleted($clearCache);
        static::restored($clearCache);
    }

    public static function getCachedList()
    {
        $user = auth()->user();
        $cacheKey = 'faculties_list';

        // if ($user && !$user->can('system.users.bypass_faculty_filter') && $user->faculty_id) {
        //     $cacheKey .= '_fac_' . $user->faculty_id;
        // }
        return Cache::remember($cacheKey, 86400, function () {
            return self::select('id', 'name')->get();
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('faculty')
            ->setDescriptionForEvent(fn (string $eventName) => match ($eventName) {
                'created' => "faculty_created|{\"name\":\"{$this->name}\"}",
                'updated' => "faculty_updated|{\"name\":\"{$this->name}\"}",
                'deleted' => "faculty_deleted|{\"name\":\"{$this->name}\"}",
                'restored' => "faculty_restored|{\"name\":\"{$this->name}\"}",
                default => "faculty_triggered|{\"event\":\"{$eventName}\",\"name\":\"{$this->name}\"}",
            });
    }

    public function majors()
    {
        return $this->hasManyThrough(Major::class, Department::class);
    }

    public function departments()
    {
        return $this->hasMany(Department::class);
    }

    /**
     * Get Faculty where a specific teacher is assigned to any curriculum subjects
     *
     * @param  int  $teacherId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getMyFaculty($teacherId)
    {
        return self::whereHas('majors.majorDegreeLevels.curriculums.curriculumSubjects', function ($query) use ($teacherId) {
            $query->where('teacher_id', $teacherId);
        })->get();
    }
}
