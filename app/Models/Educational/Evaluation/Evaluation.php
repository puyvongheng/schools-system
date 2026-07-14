<?php

namespace App\Models\Educational\Evaluation;

use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Timetable\StudyShift;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
    use HasFactory;

    protected $table = 'evaluations';

    protected $fillable = [
        'form_id',
        'teacher_id',
        'good_points',
        'improvements',
        'hashed_student_token',
    ];

    protected $casts = [
        'form_id' => 'integer',
        'teacher_id' => 'integer',
        'good_points' => 'string',
        'improvements' => 'string',
        'hashed_student_token' => 'string',
    ];

    protected static function booted()
    {
        // Delete associated scores when the evaluation is deleted
        static::deleting(function ($evaluation) {
            $evaluation->scores()->delete();
        });

        static::addGlobalScope(new \App\Models\Scopes\FacultyScope);

        $clearCache = function () {
            \App\Services\CacheHelper::clearKeys('evaluation_dashboard_keys');
            $userId = auth()->id();
            if ($userId) {
                \App\Services\CacheHelper::clearKeys("student_dashboard_{$userId}_keys");
            }
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public function form()
    {
        return $this->belongsTo(EvaluationForm::class, 'form_id');
    }

    public function academicYear()
    {
        return $this->hasOneThrough(AcademicYear::class, EvaluationForm::class, 'id', 'id', 'form_id', 'academic_year_id');
    }

    public function semester()
    {
        return $this->hasOneThrough(Semester::class, EvaluationForm::class, 'id', 'id', 'form_id', 'semester_id');
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function majorDegreeLevel()
    {
        return $this->hasOneThrough(MajorDegreeLevel::class, EvaluationForm::class, 'id', 'id', 'form_id', 'major_degree_level_id');
    }

    public function studyShift()
    {
        return $this->hasOneThrough(StudyShift::class, EvaluationForm::class, 'id', 'id', 'form_id', 'study_shift_id');
    }

    public function scores()
    {
        return $this->hasMany(EvaluationScore::class);
    }

    public function getYearLevelAttribute()
    {
        return $this->form?->year_level;
    }

    public function toArray()
    {
        $array = parent::toArray();
        $user = auth()->user();

        if ($this->is_anonymous) {
            $canSeeIdentity = false;

            if ($user) {
                if ($user->hasRole('student') && $user->student?->id === $this->student_id) {
                    $canSeeIdentity = true;
                }
            }

            if (! $canSeeIdentity) {
                unset($array['student_id']);
                unset($array['student']);
                $array['student'] = [
                    'full_name' => 'Anonymous Student',
                    'is_anonymous' => true,
                ];
            }
        }

        return $array;
    }

    public static function generate_hash($auth_id, $teacherId, $formId, $academicYearId)
    {
        if (! $auth_id || ! $teacherId || ! $formId) {
            return null;
        }
        $salt = config('app.key');

        return hash('sha256', $auth_id.$salt.$teacherId.$formId.$academicYearId);
    }

    public static function verify($formId, $academicYearId, $teacherIds)
    {
        if (empty($teacherIds)) {
            return false;
        }
        $identifier = auth()->check() ? auth()->id() : session()->getId();
        $hashes = [];
        foreach ($teacherIds as $teacherId) {
            $hashes[] = static::generate_hash($identifier, $teacherId, $formId, $academicYearId);
        }

        return static::whereIn('hashed_student_token', $hashes)->exists();
    }

    public static function createWithHashing(array $attributes = [])
    {
        $studentId = auth()->id();
        $teacherId = $attributes['teacher_id'] ?? null;
        $formId = $attributes['form_id'] ?? null;

        if (! $formId) {
            throw new \Exception('តម្រូវឱ្យមាន Form ID ដើម្បីវាយតម្លៃ។');
        }
        $form = EvaluationForm::findOrFail($formId);
        $academicYearId = $form->academic_year_id;
        if (! $studentId && $form->requires_login) {
            throw new \Exception('តម្រូវឱ្យមានការចូលប្រើប្រាស់ប្រព័ន្ធ (Login) ដើម្បីវាយតម្លៃ។');
        }
        // Use Session ID as identifier for guests
        $identifier = $studentId ?: session()->getId();
        // បង្កើត Hash Token
        $hashedToken = static::generate_hash($identifier, $teacherId, $formId, $academicYearId);

        // ពិនិត្យភាពស្ទួន
        if (static::where('hashed_student_token', $hashedToken)->exists()) {
            if ($studentId) {
                throw new \Exception('អ្នកបានវាយតម្លៃគ្រូនេះសម្រាប់ឆមាស/ឆ្នាំសិក្សានេះរួចរាល់ហើយ។');
            } else {
                throw new \Exception('អ្នកបានវាយតម្លៃគ្រូនេះរួចរាល់ហើយ (Guest Submission Detected)។');
            }
        }

        return static::query()->create([
            'form_id' => $formId,
            'teacher_id' => $teacherId,
            'good_points' => $attributes['good_points'] ?? null,
            'improvements' => $attributes['improvements'] ?? null,
            'hashed_student_token' => $hashedToken,
            'is_anonymous' => true,
        ]);
    }
}
