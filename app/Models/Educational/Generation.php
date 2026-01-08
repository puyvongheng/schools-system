<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Educational\AcademicYear;

class Generation extends Model
{
    protected $table = 'generations';

    protected $fillable = [
        'name',
        'start_year',
        'end_year',
        'academic_year_id'
    ];




    /**
     * 🔗 1. ទំនាក់ទំនងទៅកាន់ ឆ្នាំសិក្សា (Academic Year)
     * ជំនាន់នេះស្ថិតនៅក្រោមឆ្នាំសិក្សាណា?
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    /**
     * 🔗 2. ទំនាក់ទំនងទៅកាន់ ការចុះឈ្មោះ (Enrollments)
     * តើមានសិស្សប៉ុន្មាននាក់ចុះឈ្មោះក្នុងជំនាន់នេះ?
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class, 'generation_id');
    }
}
