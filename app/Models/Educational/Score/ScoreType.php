<?php

namespace App\Models\Educational\Score;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ScoreType extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'score_types';

    protected $fillable = [
        'name',
        'max_score',
        'min_score',
    ];

    protected $casts = [
        'name' => 'string',
        'max_score' => 'decimal:2',
        'min_score' => 'decimal:2',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'max_score', 'min_score'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('score_type')
            ->setDescriptionForEvent(fn (string $eventName) => "Score Type \"{$this->name}\" was {$eventName}.");
    }
}
