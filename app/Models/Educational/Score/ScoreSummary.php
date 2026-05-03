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
        'score_period_id',
        'subject_id',
        'total_score',
        'average',
        'gpa',
        'rank',
        'grade',
        'teacher_comment',
    ];

    public function enrollment()
    {
        return $this->belongsTo(StudentEnrollment::class, 'student_enrollment_id');
    }

    public function period()
    {
        return $this->belongsTo(ScorePeriod::class, 'score_period_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }
}
