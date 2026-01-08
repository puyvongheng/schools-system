<?php

namespace App\Models\Educational;

use App\Models\Educational\AcademicYear;
use App\Models\Educational\Term;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Semester extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'academic_year_id', 'start_date', 'end_date'];

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function terms()
    {
        return $this->hasMany(Term::class);
    }
}
