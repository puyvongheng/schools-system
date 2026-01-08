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

    // 🔹 ជំនាញ (Major)
    public function major()
    {
        return $this->belongsTo(Major::class);
    }

    // 🔹 សញ្ញាបត្រ (Degree Level)
    public function degreeLevel()
    {
        return $this->belongsTo(DegreeLevel::class);
    }

    // 🔹 តម្លៃសិក្សា (Pricing)
    public function pricings()
    {
        return $this->hasMany(MajorPricing::class);
    }
}
