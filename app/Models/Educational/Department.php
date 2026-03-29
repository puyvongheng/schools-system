<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use App\Models\Educational\{Faculty, Major};
    

use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Department extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'name', 
        'faculty_id'
        ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'faculty_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('department')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created'  => "Department \"{$this->name}\" was created.",
                'updated'  => "Department \"{$this->name}\" was updated.",
                'deleted'  => "Department \"{$this->name}\" was deleted.",
                'restored' => "Department \"{$this->name}\" was restored.",
                default    => "Department \"{$this->name}\" triggered {$eventName}.",
            });
    }

    protected $casts = [
        'name' => 'string',
        'faculty_id' => 'integer',
    ];

    public function faculty()
    {
        return $this->belongsTo(Faculty::class);
    }

    public function majors()
    {
        return $this->hasMany(Major::class);
    }
}
