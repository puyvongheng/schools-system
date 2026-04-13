<?php

namespace App\Models\Educational\Structure;

use Illuminate\Database\Eloquent\Model;

use App\Models\Educational\{MajorDegreeLevel, TuitionFee};

use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Major extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'name', 
        'department_id',
        'duration_years'
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'department_id', 'duration_years'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('major')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created'  => "Major \"{$this->name}\" was created.",
                'updated'  => "Major \"{$this->name}\" was updated.",
                'deleted'  => "Major \"{$this->name}\" was deleted.",
                'restored' => "Major \"{$this->name}\" was restored.",
                default    => "Major \"{$this->name}\" triggered {$eventName}.",
            });
    }

    protected $casts = [
        'name' => 'string',
        'department_id' => 'integer',
        'duration_years' => 'integer',
    ];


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
}
