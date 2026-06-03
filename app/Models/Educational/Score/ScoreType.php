<?php
namespace App\Models\Educational\Score;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class ScoreType extends Model
{
    use LogsActivity, HasFactory;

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
            ->setDescriptionForEvent(fn(string $eventName) => "Score Type \"{$this->name}\" was {$eventName}.");
    }
}
