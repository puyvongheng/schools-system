<?php

namespace App\Models\Educational\Structure;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Curriculum\Curriculum;

use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class MajorDegreeLevel extends Model
{
    use HasFactory;
    use LogsActivity;

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\DepartmentScope);
        static::saved(fn() => \Illuminate\Support\Facades\Cache::forget('major_degree_levels_list'));
        static::deleted(fn() => \Illuminate\Support\Facades\Cache::forget('major_degree_levels_list'));
    }

    protected $fillable = [
        'major_id',
        'degree_level_id',
        'tuition_fee',
        'duration_years',
        'is_active',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['major_id', 'degree_level_id', 'tuition_fee', 'duration_years', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('majordegreelevel')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created'  => "mdl_created|{\"name\":\"" . ($this->major->name ?? '') . " (" . ($this->degreeLevel->name ?? '') . ")\"}",
                'updated'  => "mdl_updated|{\"name\":\"" . ($this->major->name ?? '') . " (" . ($this->degreeLevel->name ?? '') . ")\"}",
                'deleted'  => "mdl_deleted|{\"name\":\"" . ($this->major->name ?? '') . " (" . ($this->degreeLevel->name ?? '') . ")\"}",
                default    => "mdl_triggered|{\"event\":\"{$eventName}\",\"name\":\"" . ($this->major->name ?? '') . " (" . ($this->degreeLevel->name ?? '') . ")\"}",
            });
    }

    protected $casts = [
        'major_id' => 'integer',
        'degree_level_id' => 'integer',
        'tuition_fee' => 'decimal:2',
        'duration_years' => 'integer',
        'is_active' => 'boolean',
    ];

    public function major()
    {
        return $this->belongsTo(Major::class);
    }
    public function degreeLevel()
    {
        return $this->belongsTo(DegreeLevel::class);
    }
    public function curriculums()
    {
        return $this->hasMany(Curriculum::class);
    }

    public static function getCachedList()
    {
        $user = auth()->user();
        $cacheKey = 'major_degree_levels_list';
        if ($user && !$user->can('system.users.bypass_faculty_filter') && $user->department_id) {
            $cacheKey .= '_dept_' . $user->department_id;
        }

        return \Illuminate\Support\Facades\Cache::remember($cacheKey, 86400, function () {
            return self::with(['major.department', 'degreeLevel'])->get();
        });
    }

    /**
     * Get MajorDegreeLevels where a specific teacher is assigned to any curriculum subjects
     *
     * @param int $teacherId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getMyMajorDegreeLevel($teacherId)
    {
        return self::whereHas('curriculums.curriculumSubjects', function ($query) use ($teacherId) {
            $query->where('teacher_id', $teacherId);
        })->with(['major', 'degreeLevel'])->get();
    }

    /**
     * Get MajorDegreeLevels formatted for dropdowns, filtered by user role
     */
    public static function getDropdownForUser()
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        if ($user && $user->hasRole(['admin', 'Admin', 'Super-Admin'])) {
            $data = self::with(['major:id,name', 'degreeLevel:id,name'])->get();
        } else {
            $teacherId = $user->teacher->id ?? null;
            $data = $teacherId ? self::getMyMajorDegreeLevel($teacherId) : collect();
        }

        return $data->map(fn($mdl) => [
            'id' => $mdl->id,
            'name' => ($mdl->major->name ?? '') . ' (' . ($mdl->degreeLevel->name ?? '') . ')',
        ])->values();
    }
}
