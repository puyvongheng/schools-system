<?php

namespace App\Models\Educational\Evaluation;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class EvaluationForm extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'category_id',
        'subject_id',
        'slug',
        'description',
        'academic_year_id',
        'generations_id',
        'semester_id',
        'major_degree_level_id',
        'study_shift_id',
        'year_level',
        'is_active',
        'requires_login',
        'response_limit',
        'expires_at',
    ];

    public function category()
    {
        return $this->belongsTo(EvaluationCategory::class, 'category_id');
    }

    public function subject()
    {
        return $this->belongsTo(\App\Models\Educational\Structure\Subject::class);
    }

    protected $casts = [
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
        'requires_login' => 'boolean',
        'response_limit' => 'integer',
        'generations_id' => 'integer',
    ];

    protected static function booted()
    {
        static::creating(function ($form) {
            if (empty($form->slug)) {
                $form->slug = \Illuminate\Support\Str::random(10);
            }
        });

        // Delete associated evaluations when the form is deleted
        static::deleting(function ($form) {
            $form->evaluations()->each(function ($evaluation) {
                $evaluation->delete();
            });
        });
    }

    public function academicYear()
    {
        return $this->belongsTo(\App\Models\Educational\Calendar\AcademicYear::class);
    }

    public function semester()
    {
        return $this->belongsTo(\App\Models\Educational\Calendar\Semester::class);
    }

    public function majorDegreeLevel()
    {
        return $this->belongsTo(\App\Models\Educational\Structure\MajorDegreeLevel::class);
    }

    public function studyShift()
    {
        return $this->belongsTo(\App\Models\Educational\Timetable\StudyShift::class);
    }

    public function teachers()
    {
        return $this->belongsToMany(\App\Models\Educational\Teacher\Teacher::class, 'evaluation_form_teachers', 'form_id', 'teacher_id')
            ->withPivot('subject_id')
            ->withTimestamps();
    }

    public function evaluations()
    {
        return $this->hasMany(Evaluation::class, 'form_id');
    }

    public function criteria()
    {
        return $this->belongsToMany(EvaluationCriteria::class, 'evaluation_form_criteria', 'form_id', 'criteria_id')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderBy('pivot_sort_order');
    }

    public function allScores()
    {
        return $this->hasManyThrough(EvaluationScore::class, Evaluation::class, 'form_id', 'evaluation_id');
    }
}
