<?php

namespace App\Models\Educational\Structure;
use App\Models\Educational\Teacher\Teacher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Illuminate\Support\Facades\Cache;

class Subject extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'code',
        'name',
        'major_id',
        'credit',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'name', 'major_id', 'credit'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('subject')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created'  => "subject_created|{\"name\":\"{$this->name}\"}",
                'updated'  => "subject_updated|{\"name\":\"{$this->name}\"}",
                'deleted'  => "subject_deleted|{\"name\":\"{$this->name}\"}",
                'restored' => "subject_restored|{\"name\":\"{$this->name}\"}",
                default    => "subject_triggered|{\"event\":\"{$eventName}\",\"name\":\"{$this->name}\"}",
            });
    }
    protected $casts = [
        'code' => 'string',
        'name' => 'string',
        'major_id' => 'integer',
        'credit' => 'integer',
    ];

    public function major()
    {
        return $this->belongsTo(Major::class);
    }


    public function teachers()
    {
        return $this->belongsToMany(Teacher::class, 'subject_teacher');
    }

    public function subjects() {
        return $this->belongsToMany(Subject::class, 'subject_teacher');
    }

    protected static function booted()
    {
        $clearCache = function ($subject) {
            Cache::forget('subjects_list_all');
            Cache::forget('subjects_list_' . $subject->major_id);
        };
        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public static function getCachedList($majorId = null)
    {
        $cacheKey = 'subjects_list_' . ($majorId ?? 'all');
        
        return Cache::rememberForever($cacheKey, function () use ($majorId) {
            if ($majorId) {
                return self::with('major')->where('major_id', $majorId)->get();
            }
            return self::with('major')->orderBy('major_id')->get();
        });
    }
}
