<?php

namespace App\Models\Educational;

use App\Models\Educational\Major;
use App\Models\Educational\Teacher\Teacher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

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
                'created'  => "Subject \"{$this->name}\" was created.",
                'updated'  => "Subject \"{$this->name}\" was updated.",
                'deleted'  => "Subject \"{$this->name}\" was deleted.",
                'restored' => "Subject \"{$this->name}\" was restored.",
                default    => "Subject \"{$this->name}\" triggered {$eventName}.",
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
}
