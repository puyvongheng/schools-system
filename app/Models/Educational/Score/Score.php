<?php

namespace App\Models\Educational\Score;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Models\User;
use App\Models\Educational\StudentEnrollment;
use App\Models\Educational\Teacher;
use App\Models\Educational\Subject;
use App\Models\Educational\Semester;
use App\Models\Educational\Score\ScoreType;

class Score extends Model
{
    use HasFactory;

    protected $table = 'scores';

    /**
     * Fields that are mass assignable
     */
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

    /**
     * Casts
     */
    protected $casts = [
        'score' => 'decimal:2',
        'is_retake' => 'boolean',
        'retake_attempt' => 'integer',
    ];

    /* ================= RELATIONSHIPS ================= */

    /**
     * Student enrollment (context)
     */
    public function studentEnrollment()
    {
        return $this->belongsTo(StudentEnrollment::class);
    }

    /**
     * Semester (since enrollment has no semester yet)
     */
    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    /**
     * Subject
     */
    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * Score type (Midterm, Final, Quiz…)
     */
    public function scoreType()
    {
        return $this->belongsTo(ScoreType::class);
    }

    /**
     * Retake: original score
     */
    public function replacedScore()
    {
        return $this->belongsTo(self::class, 'replaced_score_id');
    }

    /**
     * Retake: new scores that replace this score
     */
    public function retakeScores()
    {
        return $this->hasMany(self::class, 'replaced_score_id');
    }

    /**
     * Teacher who entered the score
     */
    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    /**
     * User who created/edited the score
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }
}
