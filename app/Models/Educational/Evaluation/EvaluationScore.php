<?php

namespace App\Models\Educational\Evaluation;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluationScore extends Model
{
    use HasFactory;
    protected $table = 'evaluation_scores';
    protected $fillable = [
        'evaluation_id',
        'criteria_id',
        'score',
    ];
    protected $casts = [
        'evaluation_id' => 'integer',
        'criteria_id' => 'integer',
        'score' => 'float',
    ];

     protected static function booted()
    {
        // Delete associated scores when the evaluation is deleted
        static::deleting(function ($score) {
            $score->evaluation()->delete();
        });
    }
    

    protected $appends = ['scoreteacher'];

    public function getScoreteacherAttribute()
    {
        return self::getScoreteacher($this->score);
    }

    public static function getScoreTeacher($score)
    {
        if ($score < 3) {
            return 'ខ្សោយ';
        }

        if ($score < 3.6) {
            return 'មធ្យម';
        }

        if ($score < 4.2) {
            return 'ល្អបង្គួរ';
        }

        if ($score < 4.9) {
            return 'ល្អ';
        }

        return 'ល្អណាស់';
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
