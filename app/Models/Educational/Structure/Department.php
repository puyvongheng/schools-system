<?php

namespace App\Models\Educational\Structure;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Department extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $table = 'departments';

    protected $fillable = [
        'name',
        'faculty_id',
    ];

    protected $casts = [
        'name' => 'string',
        'faculty_id' => 'integer',
    ];

    protected static function booted()
    {
        // static::addGlobalScope(new \App\Models\Scopes\FacultyScope);
        $clearCache = function () {
            \Illuminate\Support\Facades\Cache::forget('departments_list');
            \App\Services\CacheHelper::clearKeys('evaluation_dashboard_keys');
            \App\Services\CacheHelper::clearKeys('dashboard_data_keys');
        };

        static::saved($clearCache);
        static::deleted($clearCache);
        static::restored($clearCache);
    }

    public static function getCachedList()
    {
        $user = auth()->user();
        $cacheKey = 'departments_list';
        if ($user && ! $user->can('system.users.bypass_faculty_filter') && $user->faculty_id) {
            $cacheKey .= '_fac_'.$user->faculty_id;
        }

        return \Illuminate\Support\Facades\Cache::remember($cacheKey, 86400, function () {
            return self::select('id', 'name', 'faculty_id')->get();
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'faculty_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('department')
            ->setDescriptionForEvent(fn (string $eventName) => match ($eventName) {
                'created' => "department_created|{\"name\":\"{$this->name}\"}",
                'updated' => "department_updated|{\"name\":\"{$this->name}\"}",
                'deleted' => "department_deleted|{\"name\":\"{$this->name}\"}",
                'restored' => "department_restored|{\"name\":\"{$this->name}\"}",
                default => "department_triggered|{\"event\":\"{$eventName}\",\"name\":\"{$this->name}\"}",
            });
    }

    public function faculty()
    {
        return $this->belongsTo(Faculty::class);
    }

    public function majors()
    {
        return $this->hasMany(Major::class);
    }

    /**
     * Get Departments where a specific teacher is assigned to any curriculum subjects
     *
     * @param  int  $teacherId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getMyDepartment($teacherId)
    {
        return self::whereHas('majors.majorDegreeLevels.curriculums.curriculumSubjects', function ($query) use ($teacherId) {
            $query->where('teacher_id', $teacherId);
        })->with(['faculty'])->get();
    }
}
