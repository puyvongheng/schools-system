<?php

namespace App\Models\Educational\Evaluation;

use App\Enums\EvaluatorType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class EvaluationForm extends Model
{
    use HasFactory;

    protected $table = 'evaluation_forms';

    protected $fillable = [
        'title',
        'category_id',
        'evaluator_type',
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

    protected $casts = [
        'title' => 'string',
        'category_id' => 'integer',
        'evaluator_type' => EvaluatorType::class,
        'academic_year_id' => 'integer',
        'generations_id' => 'integer',
        'semester_id' => 'integer',
        'major_degree_level_id' => 'integer',
        'study_shift_id' => 'integer',
        'year_level' => 'integer',
        'is_active' => 'boolean',
        'requires_login' => 'boolean',
        'response_limit' => 'integer',
        'expires_at' => 'datetime',
    ];

    protected $appends = ['slug'];

    public function category()
    {
        return $this->belongsTo(EvaluationCategory::class, 'category_id');
    }

    public function getSlugAttribute()
    {
        return base64_encode($this->id);
    }

    protected static function booted()
    {
        static::saved(function ($form) {
            Cache::forget("evaluation_form_id_{$form->id}");
            \App\Services\CacheHelper::clearKeys("evaluation_form_{$form->id}_keys");
            \App\Services\CacheHelper::clearKeys('evaluation_dashboard_keys');
        });

        // Delete associated evaluations when the form is deleted
        static::deleting(function ($form) {
            $form->evaluations()->each(function ($evaluation) {
                $evaluation->delete();
            });
        });

        static::deleted(function ($form) {
            Cache::forget("evaluation_form_id_{$form->id}");
            \App\Services\CacheHelper::clearKeys("evaluation_form_{$form->id}_keys");
            \App\Services\CacheHelper::clearKeys('evaluation_dashboard_keys');
        });

        static::addGlobalScope(new \App\Models\Scopes\FacultyScope);
    }

    public function academicYear()
    {
        return $this->belongsTo(\App\Models\Educational\Calendar\AcademicYear::class);
    }

    public function generation()
    {
        return $this->belongsTo(\App\Models\Educational\Calendar\AcademicYear::class, 'generations_id');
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

    public static function getActiveForm($academicYearId, $semesterId, $enrollment)
    {
        $curriculum = $enrollment->curriculum;

        return self::where('is_active', true)
            ->where('academic_year_id', $academicYearId)
            ->where('semester_id', $semesterId)
            ->where(function ($q) use ($curriculum) {
                $q->whereNull('major_degree_level_id')
                    ->orWhere('major_degree_level_id', $curriculum->major_degree_level_id);
            })
            ->where(function ($q) use ($curriculum) {
                $q->whereNull('year_level')
                    ->orWhere('year_level', $curriculum->year_level);
            })
            ->where(function ($q) use ($curriculum) {
                $q->whereNull('study_shift_id')
                    ->orWhere('study_shift_id', $curriculum->shift_id);
            })
            ->where(function ($q) use ($curriculum) {
                $q->whereNull('generations_id')
                    ->orWhere('generations_id', $curriculum->generation_id);
            })
            ->orderByRaw('major_degree_level_id IS NOT NULL DESC') // Prioritize specific forms
            ->orderByRaw('year_level IS NOT NULL DESC')
            ->first();
    }

    public function isCompletedByStudent($userId, array $teacherIds)
    {
        if (empty($teacherIds)) {
            return true;
        }

        $identifier = $userId ?: session()->getId();

        $hashes = [];
        foreach ($teacherIds as $teacherId) {
            $hashes[] = Evaluation::generate_hash($identifier, $teacherId, $this->id, $this->academic_year_id);
        }

        $submittedCount = Evaluation::whereIn('hashed_student_token', $hashes)->count();

        return $submittedCount >= count($teacherIds);
    }

    public function isCompletedByManagement($userId, array $teacherIds)
    {
        if (empty($teacherIds)) {
            return true;
        }

        $identifier = $userId ?: session()->getId();

        $hashes = [];
        foreach ($teacherIds as $teacherId) {
            $hashes[] = Evaluation::generate_hash($identifier, $teacherId, $this->id, $this->academic_year_id);
        }

        $submittedCount = Evaluation::whereIn('hashed_student_token', $hashes)->count();

        return $submittedCount >= count($teacherIds);
    }

    public function allScores()
    {
        return $this->hasManyThrough(EvaluationScore::class, Evaluation::class, 'form_id', 'evaluation_id');
    }
}
