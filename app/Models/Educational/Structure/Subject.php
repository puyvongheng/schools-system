<?php

namespace App\Models\Educational\Structure;

use App\Models\Educational\Teacher\Teacher;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Subject extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $table = 'subjects';

    protected $fillable = [
        'code',
        'name',
        'faculty_id',
        'credit',
    ];

    protected $casts = [
        'code' => 'string',
        'name' => 'string',
        'faculty_id' => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'name', 'faculty_id', 'credit'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('subject')
            ->setDescriptionForEvent(fn (string $eventName) => match ($eventName) {
                'created' => "subject_created|{\"name\":\"{$this->name}\"}",
                'updated' => "subject_updated|{\"name\":\"{$this->name}\"}",
                'deleted' => "subject_deleted|{\"name\":\"{$this->name}\"}",
                'restored' => "subject_restored|{\"name\":\"{$this->name}\"}",
                default => "subject_triggered|{\"event\":\"{$eventName}\",\"name\":\"{$this->name}\"}",
            });
    }

    public function faculty()
    {
        return $this->belongsTo(Faculty::class);
    }

    public function teachers()
    {
        return $this->belongsToMany(Teacher::class, 'teacher_subjects');
    }

    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'teacher_subjects');
    }

    protected static function booted()
    {
        $clearCache = function ($subject) {
            Cache::forget('subjects_list_all');
            Cache::forget('subjects_list_'.$subject->faculty_id);
            \App\Services\CacheHelper::clearKeys('dashboard_data_keys');
            \App\Services\CacheHelper::clearKeys('evaluation_form_teachers_keys');
        };
        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public static function getCachedList($facultyId = null)
    {
        $cacheKey = 'subjects_list_'.($facultyId ?? 'all');

        return Cache::remember($cacheKey, 86400, function () use ($facultyId) {
            $query = self::select('id', 'name', 'code', 'faculty_id');
            if ($facultyId) {
                return $query->where('faculty_id', $facultyId)->get();
            }

            return $query->orderBy('faculty_id')->get();
        });
    }
}
