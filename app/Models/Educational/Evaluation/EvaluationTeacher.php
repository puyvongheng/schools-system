<?php

namespace App\Models\Educational\Evaluation;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluationTeacher extends Model
{
    use HasFactory;

    /**
     * The table used is the pivot table between evaluation_forms and teachers.
     */
    protected $table = 'evaluation_form_teachers';

    protected $fillable = [
        'form_id',
        'teacher_id',
        'subject_id',
    ];

    // ===========================
    // Relationships
    // ===========================

    /**
     * The EvaluationForm this record belongs to.
     */
    public function form()
    {
        return $this->belongsTo(EvaluationForm::class, 'form_id');
    }

    /**
     * The Teacher assigned to this form entry.
     */
    public function teacher()
    {
        return $this->belongsTo(\App\Models\Educational\Teacher\Teacher::class, 'teacher_id');
    }

    /**
     * The Subject assigned to this form entry.
     */
    public function subject()
    {
        return $this->belongsTo(\App\Models\Educational\Structure\Subject::class, 'subject_id');
    }

    /**
     * Evaluations submitted for this teacher and subject on this form.
     */
    public function evaluations()
    {
        return $this->hasMany(Evaluation::class, 'form_id', 'form_id')
            ->where('teacher_id', $this->teacher_id)
            ->where('subject_id', $this->subject_id);
    }

    /**
     * All scores for this teacher's evaluations on this form.
     */
    public function scores()
    {
        return $this->hasManyThrough(
            EvaluationScore::class,
            Evaluation::class,
            'form_id',    // FK on evaluations → form_id
            'evaluation_id', // FK on evaluation_scores → evaluation_id
            'form_id',    // local key on evaluation_form_teachers
            'id'          // local key on evaluations
        );
    }
}
