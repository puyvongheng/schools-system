<?php

namespace App\Models\Educational\Score;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Student\StudentEnrollment;

class Score extends Model
{
    use HasFactory;

    protected $table = 'scores';

    protected $fillable = [
        'student_enrollment_id',
        'semester_id',
        'subject_id',
        'score_type_id',
        'score',
        'is_retake',
        'retake_attempt',
        'replaced_score_id',
        'teacher_id',
        'created_by_id',
    ];

    protected $casts = [
        'score' => 'decimal:2',
        'is_retake' => 'boolean',
        'retake_attempt' => 'integer',
    ];

    public function studentEnrollment()
    {
        return $this->belongsTo(StudentEnrollment::class);
    }


    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function scoreType()
    {
        return $this->belongsTo(ScoreType::class);
    }


    public function replacedScore()
    {
        return $this->belongsTo(self::class, 'replaced_score_id');
    }

    public function retakeScores()
    {
        return $this->hasMany(self::class, 'replaced_score_id');
    }


    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }
}
