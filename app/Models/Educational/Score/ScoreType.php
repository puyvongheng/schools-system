<?php

namespace App\Models\Educational\Score;

use App\Models\Educational\School;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;



class ScoreType extends Model
{
    use HasFactory;

    protected $table = 'score_types';

    protected $fillable = [
        'name',
        'max_score',
        'weight',
        'school_id',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }
}
