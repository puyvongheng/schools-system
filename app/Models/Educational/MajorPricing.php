<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MajorPricing extends Model
{
    use HasFactory;

    protected $fillable = [
        'academic_year_id',
        'major_degree_level_id',
        'tuition_fee',


        'discount_type',
        'discount_value',
        'is_active',
        'effective_date',
        'expiry_date',
        'max_students',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'effective_date' => 'date',
        'expiry_date' => 'date',
        'tuition_fee' => 'decimal:2',
        // 'final_fee' => 'decimal:2',
        'discount_value' => 'decimal:2',
    ];


    /**
     * 📘 Relationship to Academic Year
     */
    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function DegreeLevel()
    {
        return $this->belongsTo(MajorDegreeLevel::class, 'major_degree_level_id');
           
    }



    public function majorDegreeLevel()
    {
        return $this->belongsTo(MajorDegreeLevel::class, 'major_degree_level_id')
            ->with(['major.department.faculty', 'degreeLevel']);
    }




    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }


    public function scopeCurrentlyEffective($query)
    {

        $today = now()->toDateString();
        return $query

            ->where('is_active', true)

            ->where(function ($q) use ($today) { $q->whereNull('effective_date') ->orWhere('effective_date', '<=', $today);})

            ->where(function ($q) use ($today) { $q->whereNull('expiry_date') ->orWhere('expiry_date', '>=', $today); })
            
            ->where(function ($q) { $q->whereNull('max_students')  ->orWhere('max_students', '>', 0); });
            
            ;
    }


  
}
