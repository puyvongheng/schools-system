<?php

namespace App\Models\Educational\Certificate;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\User;

class HonorCertificate extends Model
{
    protected $fillable = [
        'student_id',
        'academic_year_id',
        'semester_id',
        'rank',
        'avg_score',
        'total_score',
        'gpa',
        'grade',
        'description',
        'is_passing',
        'note',
        'issued_date',
        'issued_by',
    ];

    protected $casts = [
        'is_passing'   => 'boolean',
        'issued_date'  => 'date',
        'avg_score'    => 'float',
        'total_score'  => 'float',
        'gpa'          => 'float',
    ];

    public function student()      { return $this->belongsTo(Student::class); }
    public function academicYear() { return $this->belongsTo(AcademicYear::class); }
    public function semester()     { return $this->belongsTo(Semester::class); }
    public function issuedBy()     { return $this->belongsTo(User::class, 'issued_by'); }
}
