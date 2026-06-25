<?php

namespace App\Models\Educational\Curriculum;

use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Teacher\Teacher;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;

class CurriculumSubject extends Pivot
{
    use HasFactory;

    protected $table = 'curriculum_subjects';

    protected $fillable = [
        'curriculum_id',
        'subject_id',
        'teacher_id',
        'credit',
        'hours',
        'sessions',
    ];

    protected $casts = [
        'curriculum_id' => 'integer',
        'subject_id' => 'integer',
        'teacher_id' => 'integer',
        'credit' => 'integer',
        'hours' => 'integer',
        'sessions' => 'integer',
    ];

    public function curriculum()
    {
        return $this->belongsTo(Curriculum::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }
}
