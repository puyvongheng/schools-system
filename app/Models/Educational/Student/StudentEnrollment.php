<?php

namespace App\Models\Educational\Student;

use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Structure\MajorDegreeLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

enum EnrollmentStatus: string
{
    case Pending = 'pending';
    case Registered = 'registered';
    case Active = 'active';
    case Graduated = 'graduated';
    case Dropped = 'dropped';
    case Transferred = 'transferred';
    case Suspended = 'suspended';
}

class StudentEnrollment extends Model
{
    use HasFactory;

    protected $table = 'student_enrollments';

    protected $fillable = [
        'student_id',
        'curriculum_id',
        'academic_year_id',
        'semester_id',
        'remarks',
        'status',
    ];

    protected $casts = [
        'student_id' => 'integer',
        'curriculum_id' => 'integer',
        'semester_id' => 'integer',
        'academic_year_id' => 'integer',
        'status' => EnrollmentStatus::class,
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = ['academic_year', 'major', 'shift'];

    public function curriculum()
    {
        return $this->belongsTo(Curriculum::class, 'curriculum_id');
    }

    public function generation()
    {
        return $this->belongsTo(\App\Models\Educational\Calendar\AcademicYear::class, 'generation_id');
    }

    public function majorDegreeLevel()
    {
        return $this->belongsTo(MajorDegreeLevel::class);
    }

    public function getAcademicYearAttribute()
    {
        return $this->curriculum?->academicYear;
    }

    public function getMajorAttribute()
    {
        return $this->curriculum?->majorDegreeLevel?->major;
    }

    public function getShiftAttribute()
    {
        return $this->curriculum?->studyShift;
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(\App\Models\Educational\Calendar\AcademicYear::class, 'academic_year_id');
    }

    public static function deleteEnrollment($enrollmentId)
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($enrollmentId) {
            $enrollment = self::findOrFail($enrollmentId);
            $enrollment->scores()->delete();

            return $enrollment->delete();
        });
    }

    public function scores()
    {
        return $this->hasMany(\App\Models\Educational\Score\Score::class, 'student_enrollment_id');
    }

    protected static function booted()
    {
        // Automation handled in enrollWithPayment
        $clearCache = function ($enrollment) {
            \App\Services\CacheHelper::clearKeys('dashboard_data_keys');
            if ($enrollment->student) {
                $userId = $enrollment->student->user_id;
                if ($userId) {
                    \App\Services\CacheHelper::clearKeys("student_dashboard_{$userId}_keys");
                }
            }
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }
}
