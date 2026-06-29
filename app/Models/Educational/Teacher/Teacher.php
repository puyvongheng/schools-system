<?php

namespace App\Models\Educational\Teacher;

use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Timetable\TimeSlot;
use App\Models\User;
use App\Models\UserInformation\UserInformation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

enum TeacherPosition: string
{
    case Teacher = 'teacher';
    case Rector = 'rector';
    case Dean = 'dean';
    case HeadOfDepartment = 'head_of_department';
    case ViceRector = 'vice_rector';

    // Keep for compatibility
    case Principal = 'principal';
    case VicePrincipal = 'vice_principal';
}

class Teacher extends Model
{
    use HasFactory, LogsActivity;

    protected static function booted()
    {
        // static::addGlobalScope(new \App\Models\Scopes\FacultyScope);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'position', 'user_information_id', 'departments_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('teacher')
            ->setDescriptionForEvent(function (string $eventName) {
                $name = $this->userInformation ? ($this->userInformation->first_name.' '.$this->userInformation->last_name) : 'Unknown';
                $key = "teacher_{$eventName}";

                return "{$key}|{\"name\":\"{$this->code} - {$name}\"} - 'id :' {$this->id}";
            });
    }

    protected $table = 'teachers';

    protected $fillable = [
        'code',
        'user_information_id',
        'departments_id',
        'position',
    ];

    protected $casts = [
        'code' => 'string',
        'user_information_id' => 'integer',
        'departments_id' => 'integer',
        'position' => TeacherPosition::class,
        'hire_date' => 'date',
    ];

    // Relationships
    public function department()
    {
        return $this->belongsTo(\App\Models\Educational\Structure\Department::class, 'departments_id');
    }

    public function userInformation()
    {
        return $this->belongsTo(UserInformation::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function createWithUserInformation(?User $user, array $teacherData, array $userInfoData)
    {
        $userId = $user?->id ?? null;

        $userInfo = \App\Models\UserInformation\UserInformation::createForUser($userId, $userInfoData);

        return self::create(array_merge($teacherData, [
            'user_information_id' => $userInfo->id,
            // 'user_id' => $userId,
        ]));
    }

    public function updateWithUserInformation(array $teacherData, ?array $userInfoData = null)
    {
        $this->update($teacherData);
        if ($userInfoData && $this->userInformation) {
            $this->userInformation->updateForUser($userInfoData);
        }

        return $this;
    }

    public function leaveRequests()
    {
        return $this->hasMany(TeacherLeaveRequest::class);
    }

    // New: Relationship to Subjects
    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'teacher_subjects');
    }

    // ✅ New: Relationship to TimeSlots (Many-to-Many via the custom pivot/table)
    // ✅ New: Relationship to TimeSlots (Many-to-Many via the custom pivot/table)
    public function timeSlots()
    {
        return $this->belongsToMany(TimeSlot::class, 'timetables_teacher_teaching_time', 'teacher_id', 'time_slot_id')
            // លុប ឬ Comment ជួរ withPivot('note') នេះចេញបង
            ->withTimestamps();
    }

    /**
     * Scope for advanced teacher filtering.
     */
    public function scopeFilter($query, array $filters)
    {
        $query->where(function ($q) use ($filters) {
            if (! empty($filters['search'])) {
                $search = $filters['search'];
                $q->where('code', 'like', "%{$search}%")
                    ->orWhereHas('userInformation', function ($sq) use ($search) {
                        $sq->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('latin_first_name', 'like', "%{$search}%")
                            ->orWhere('latin_last_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            }

            if (! empty($filters['position'])) {
                $q->where('position', $filters['position']);
            }

            if (! empty($filters['subject_id'])) {
                $q->whereHas('subjects', function ($sq) use ($filters) {
                    $sq->where('subjects.id', $filters['subject_id']);
                });
            }

            if (! empty($filters['departments_id'])) {
                $q->where('departments_id', $filters['departments_id']);
            }

            if (! empty($filters['faculty_id'])) {
                $q->whereHas('department', function ($sq) use ($filters) {
                    $sq->where('faculty_id', $filters['faculty_id']);
                });
            }

            if (! empty($filters['gender'])) {
                $q->whereHas('userInformation', function ($sq) use ($filters) {
                    $sq->where('gender', $filters['gender']);
                });
            }
        });

        // Sorting Logic
        if (! empty($filters['sort_field']) && ! empty($filters['sort_order'])) {
            $field = $filters['sort_field'];
            $order = $filters['sort_order'] === 'ascend' || $filters['sort_order'] === 'asc' ? 'asc' : 'desc';

            if (in_array($field, ['name', 'gender'])) {
                $query->leftJoin('user_information', 'user_information.id', '=', 'teachers.user_information_id')
                    ->select('teachers.*');

                if ($field === 'name') {
                    $query->orderBy('user_information.first_name', $order)
                        ->orderBy('user_information.last_name', $order);
                } elseif ($field === 'gender') {
                    $query->orderBy('user_information.gender', $order);
                }
            } else {
                $query->orderBy('teachers.'.$field, $order);
            }
        } else {
            $query->orderBy('teachers.created_at', 'desc');
        }

        return $query;
    }
}
