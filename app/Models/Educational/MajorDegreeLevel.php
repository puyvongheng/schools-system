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

    public function major()
    {
        return $this->belongsTo(Major::class);
    }
    public function degreeLevel()
    {
        return $this->belongsTo(DegreeLevel::class);
    }
    public function pricings()
    {
        return $this->hasMany(MajorPricing::class);
    }
}
