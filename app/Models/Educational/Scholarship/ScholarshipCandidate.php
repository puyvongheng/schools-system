<?php

namespace App\Models\Educational\Scholarship;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Structure\MajorDegreeLevel;

class ScholarshipCandidate extends Model
{
    use HasFactory;


    protected $fillable = [
        'first_name',
        'last_name',
        'latin_first_name',
        'latin_last_name',
        'gender',
        'dob',
        'id_number',
        'phone',
        'scholarship_id',
        'major_degree_level_id',
        'is_claimed',
        'claimed_at',
        'claimed_by_student_id',
    ];

    protected $casts = [
        'dob' => 'date',
        'is_claimed' => 'boolean',
        'claimed_at' => 'datetime',
        'scholarship_id' => 'integer',
        'major_degree_level_id' => 'integer',
        'claimed_by_student_id' => 'integer',
    ];

    public function scholarship()
    {
        return $this->belongsTo(Scholarship::class);
    }

    public function majorDegreeLevel()
    {
        return $this->belongsTo(MajorDegreeLevel::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'claimed_by_student_id');
    }

    public function getFullNameAttribute()
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function getFullLatinNameAttribute()
    {
        return "{$this->latin_first_name} {$this->latin_last_name}";
    }
}
