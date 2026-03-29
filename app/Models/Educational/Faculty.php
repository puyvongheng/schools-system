<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use App\Models\Educational\{Department, Major};


use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Faculty extends Model
{
    use HasFactory;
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
                'created'  => "Faculty \"{$this->name}\" was created.",
                'updated'  => "Faculty \"{$this->name}\" was updated.",
                'deleted'  => "Faculty \"{$this->name}\" was deleted.",
                'restored' => "Faculty \"{$this->name}\" was restored.",
                default    => "Faculty \"{$this->name}\" triggered {$eventName}.",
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
}
