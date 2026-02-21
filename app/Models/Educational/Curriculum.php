<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Semester;
class Curriculum extends Model
{
    use HasFactory;

    protected $table = 'curriculums';

    protected $fillable = [
        'major_degree_level_id',
        'academic_year_id',
        'shift_id',
        'year_level',
        // 'semester',
        'semester_id',
        'name',
        'is_active',
    ];
    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function majorDegreeLevel()
    {
        return $this->belongsTo(MajorDegreeLevel::class, 'major_degree_level_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function studyShift()
    {
        return $this->belongsTo(StudyShift::class, 'shift_id');
    }

    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'curriculum_subjects', 'curriculum_id', 'subject_id')
                    ->withPivot('is_required', 'order')
                    ->withTimestamps();
    }

    public function curriculumSubjects()
    {
        return $this->hasMany(CurriculumSubject::class, 'curriculum_id');
    }
}
