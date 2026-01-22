<?php

namespace App\Models\Educational;

use App\Models\Educational\AcademicYear;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Semester extends Model
{
    use HasFactory;
    protected $fillable = [
        'name', 
        'academic_year_id', 
        'start_date', 
        'end_date',
        'status',

    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
        'status'     => 'boolean',
    ];
    

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
