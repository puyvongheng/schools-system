<?php

namespace App\Models\Educational\Score;

use App\Models\Educational\Student;
use App\Models\Educational\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;



class Score extends Model
{
    use HasFactory;

    protected $table = 'scores';

    protected $fillable = [
        'student_id',
        'exam_id',
        'school_id',
        'subject_id',
        'teacher_id',
        'user_id',
        'score_type_id',
        'score',
        'is_retake',
        'retake_attempt',
        'replaced_score_id'
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function scoreType()
    {
        return $this->belongsTo(ScoreType::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function replacedScore()
    {
        return $this->belongsTo(Score::class, 'replaced_score_id');
    }



    public function subject()
    {
        return $this->belongsTo(\App\Models\Educational\Subject::class, 'subject_id');
    }

 
}
