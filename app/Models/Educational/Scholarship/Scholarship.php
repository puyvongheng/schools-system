<?php

namespace App\Models\Educational\Scholarship;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class Scholarship extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'discount_percent',
        'admin_fee',
        'valid_semesters',
        'min_gpa_required',
        'description',
        'is_active',
    ];

    protected $casts = [
        'discount_percent' => 'decimal:2',
        'admin_fee' => 'decimal:2',
        'valid_semesters' => 'integer',
        'min_gpa_required' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function studentScholarships()
    {
        return $this->hasMany(StudentScholarship::class);
    }
}
