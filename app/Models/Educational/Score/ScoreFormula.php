<?php

namespace App\Models\Educational\Score;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScoreFormula extends Model
{
    use HasFactory;

    protected $table = 'score_formulas';

    protected $fillable = [
        'name',
        'formula',
        'description',
    ];
}
