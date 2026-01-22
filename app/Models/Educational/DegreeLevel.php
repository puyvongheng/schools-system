<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DegreeLevel extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'duration_years'
    ];

    public function majors()
    {
        return $this->belongsToMany(Major::class, 'major_degree_levels')->withPivot(['tuition_fee', 'duration_years', 'is_active'])->withTimestamps();
    }
}
