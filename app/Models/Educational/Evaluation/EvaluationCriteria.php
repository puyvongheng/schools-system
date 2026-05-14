<?php

namespace App\Models\Educational\Evaluation;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluationCriteria extends Model
{
    use HasFactory;

    protected $table = 'evaluation_criteria';

    protected $fillable = [
        'category_id',
        'code',
        'question',
        'sort_order',
        'is_active',
    ];

    public function category()
    {
        return $this->belongsTo(EvaluationCategory::class, 'category_id');
    }

    public function scores()
    {
        return $this->hasMany(EvaluationScore::class, 'criteria_id');
    }
}
