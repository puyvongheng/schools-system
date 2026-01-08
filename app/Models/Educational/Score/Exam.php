<?php

namespace App\Models\Educational\Score;

use App\Models\Educational\Major;
use App\Models\Educational\School;
use App\Models\Educational\StudentResult;
use App\Models\Educational\Subject;
use App\Models\Educational\Teacher;
use App\Models\Educational\Term;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;



class Exam extends Model
{
    use HasFactory;

    protected $table = 'exams';

    protected $fillable = [
        'school_id',
        'term_id',
        'score_type_id',
        'major_id',
        'subject_id',
        'teacher_id',
        'name',
        'exam_code',
        'exam_date',
        'start_time',
        'end_time',
        'max_score',
        'pass_score',
        'status',
        'created_by'
    ];
    public function major()
    {
        return $this->belongsTo(Major::class);
    }


    public function scoreType()
    {
        return $this->belongsTo(ScoreType::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }
    public function term()
    {
        return $this->belongsTo(Term::class);
    }


    public function results()
    {
        return $this->hasMany(StudentResult::class);
    }
    public function school()
    {
        return $this->belongsTo(School::class);
    }
}
