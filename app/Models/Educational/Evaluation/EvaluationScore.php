<?php

namespace App\Models\Educational\Evaluation;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluationScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'evaluation_id',
        'criteria_id',
        'score',
    ];

    protected $appends = ['scoreteacher'];

    public function getScoreteacherAttribute()
    {
        return self::getScoreteacher($this->score);
    }

    public static function getScoreteacher($score)
    {
        $rounded = round($score);
        if ($rounded >= 5) return 'A';
        if ($rounded >= 4) return 'B';
        if ($rounded >= 3) return 'C';
        if ($rounded >= 2) return 'D';
        if ($rounded >= 1) return 'E';
        return 'F';
    }

    public function evaluation()
    {
        return $this->belongsTo(Evaluation::class);
    }

    public function criteria()
    {
        return $this->belongsTo(EvaluationCriteria::class, 'criteria_id');
    }
}
