<?php

namespace App\Models\Educational\Structure;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;




use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Faculty extends Model
{
    use HasFactory;
    use SoftDeletes;
    use LogsActivity;

    protected $fillable = [
        'name',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('faculty')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created'  => "faculty_created|{\"name\":\"{$this->name}\"}",
                'updated'  => "faculty_updated|{\"name\":\"{$this->name}\"}",
                'deleted'  => "faculty_deleted|{\"name\":\"{$this->name}\"}",
                'restored' => "faculty_restored|{\"name\":\"{$this->name}\"}",
                default    => "faculty_triggered|{\"event\":\"{$eventName}\",\"name\":\"{$this->name}\"}",
            });
    }

    protected $casts = [
        'name' => 'string',
    ];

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
     * @param int $teacherId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getMyFaculty($teacherId)
    {
        return self::whereHas('majors.majorDegreeLevels.curriculums.curriculumSubjects', function ($query) use ($teacherId) {
            $query->where('teacher_id', $teacherId);
        })->get();
    }
}
