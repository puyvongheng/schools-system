<?php

namespace App\Models\Educational\Score;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Structure\Subject;

class ScoreSummary extends Model
{
    use HasFactory;

    protected $table = 'score_summaries';

    protected $fillable = [
        'student_enrollment_id',
        'semester_id',
        'subject_id',
        'total_score',
        'average',
        'gpa',
        'rank',
        'grade',
        'teacher_comment',
    ];

    public function studentEnrollment()
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    public function period()
    {
        return $this->belongsTo(\App\Models\Educational\Calendar\Semester::class, 'semester_id');
    }

    public function academicYear()
    {
        return $this->hasOneThrough(
            \App\Models\Educational\Calendar\AcademicYear::class,
            \App\Models\Educational\Calendar\Semester::class,
            'id', 
            'id', 
            'semester_id', 
            'academic_year_id'
        );
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }
}
