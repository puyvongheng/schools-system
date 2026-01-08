<?php

namespace App\Models\Educational;

use App\Models\Educational\Score\Exam;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class StudentResult extends Model
{
    use HasFactory;

    protected $table = 'student_results';

    protected $fillable = [
        'student_id',
        'exam_id',
        'average_score',
        'gpa',
        'result'
    ];

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
