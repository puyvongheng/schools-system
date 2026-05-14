<?php

namespace App\Models\Educational\Evaluation;

use Illuminate\Database\Eloquent\Model;

class EvaluationCategory extends Model
{
    protected $fillable = [
        'name',
        'description',
        'sort_order',
        'is_active',
    ];

    public function criteria()
    {
        return $this->hasMany(EvaluationCriteria::class, 'category_id')->orderBy('sort_order');
    }
}
