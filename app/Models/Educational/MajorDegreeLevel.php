<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MajorDegreeLevel extends Model
{
    use HasFactory;

    protected $fillable = [
        'major_id',
        'degree_level_id',
        'tuition_fee',
        'duration_years',
        'is_active',
    ];

    protected $casts = [
        'major_id' => 'integer',
        'degree_level_id' => 'integer',
        'tuition_fee' => 'decimal:2',
        'duration_years' => 'integer',
        'is_active' => 'boolean',
    ];

    public function major()
    {
        return $this->belongsTo(Major::class);
    }
    public function degreeLevel()
    {
        return $this->belongsTo(DegreeLevel::class);
    }
    public function curriculums()
    {
        return $this->hasMany(Curriculum::class);
    }
}
