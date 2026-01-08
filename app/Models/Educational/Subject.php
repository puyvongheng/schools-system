<?php

namespace App\Models\Educational;

use App\Models\Educational\Major;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'major_id',
        'credit',
        'tuition_per_credit',
    ];

    public function major()
    {
        return $this->belongsTo(Major::class);
    }


    public function scopeBySchool($query, $schoolId)
    {
        return $query->whereHas('major.department.faculty', function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        });
    }



}
