<?php
namespace App\Models\Educational\Curriculum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Educational\Timetable\StudyShift;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Student\StudentEnrollment;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Curriculum extends Model
{
    use HasFactory;
    use LogsActivity;
    protected $table = 'curriculums';
    // ១. ដាក់ឱ្យវា Eager Load ជាប្រចាំដើម្បីការពារ N+1 Query (បង្កើន Performance)
    protected $with = ['semester', 'academicYear'];
    protected $fillable = [
        'name',
        'major_degree_level_id',
        'academic_year_id',
        'semester_id',
        'generation_id',

        'shift_id',
        'year_level',
        'max_students',
        'group',
        'is_active',
        'discount_type',
        'discount_value',
        'effective_date',
        'expiry_date',
        'telegram_chat_id',
    ];
    protected $casts = [
        'major_degree_level_id' => 'integer',
        'academic_year_id' => 'integer',
        'semester_id' => 'integer',
        'shift_id' => 'integer',
        'year_level' => 'integer',
        'max_students' => 'integer',
        'group' => 'integer',
        'is_active' => 'boolean',
        'generation_id' => 'integer',
        'discount_type' => 'string',
        'discount_value' => 'decimal:2',
        'effective_date' => 'date',
        'expiry_date' => 'date',
        'telegram_chat_id' => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'name',
                'major_degree_level_id',
                'academic_year_id',
                'semester_id',
                'shift_id',
                'year_level',
                'is_active',
                'discount_type',
                'discount_value',
                'effective_date',
                'expiry_date',
                'telegram_chat_id',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('curriculum')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created' => "Curriculum \"{$this->name}\" was created.",
                'updated' => "Curriculum \"{$this->name}\" was updated.",
                'deleted' => "Curriculum \"{$this->name}\" was deleted.",
                'restored' => "Curriculum \"{$this->name}\" was restored.",
                default => "Curriculum \"{$this->name}\" triggered {$eventName}.",
            });
    }

    public function generation()
    {
        return $this->belongsTo(AcademicYear::class);
    }
    // Helper សម្រាប់ឆែកថា តើក្រុមនេះពេញឬនៅ?
    public function isFull(): bool
    {
        // សន្មតថាបងមាន relationship enrollments()
        return $this->enrollments()->count() >= $this->max_students;
    }
    // ២. Scopes: ជួយឱ្យ Query ក្នុង Controller ខ្លី (ឧទាហរណ៍៖ Curriculum::active()->get())
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
    public function scopeCurrentlyEffective($query)
    {
        $today = now()->toDateString();
        return $query->where('is_active', true)
            ->where(function ($q) use ($today) {
                $q->whereNull('effective_date')->orWhere('effective_date', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
            })
            ->where(function ($q) {
                $q->whereNull('max_students')->orWhere('max_students', '>', 0);
            });
    }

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
            ->using(CurriculumSubject::class)
            ->withPivot('is_required', 'order', 'teacher_id', 'credit', 'hours', 'sessions')
            ->withTimestamps();
    }

    public function curriculumSubjects()
    {
        return $this->hasMany(CurriculumSubject::class, 'curriculum_id');
    }

    public function leaders()
    {
        return $this->hasMany(CurriculumLeader::class, 'curriculum_id');
    }

    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class, 'curriculum_id');
    }

    public function telegramChat()
    {
        return $this->belongsTo(\App\Models\UserInformation\TelegramChat::class, 'telegram_chat_id');
    }
}

