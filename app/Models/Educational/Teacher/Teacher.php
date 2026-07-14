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
    case Management = 'management';
}

class Teacher extends Model
{
    use HasFactory, LogsActivity;

    protected static function booted()
    {
        // static::addGlobalScope(new \App\Models\Scopes\FacultyScope);
        static::deleting(function ($teacher) {
            $teacher->temp_user_info = $teacher->userInformation;
        });

        $clearCache = function () {
            \App\Services\CacheHelper::clearKeys('dashboard_data_keys');
            \App\Services\CacheHelper::clearKeys('evaluation_dashboard_keys');
            \App\Services\CacheHelper::clearKeys('evaluation_form_teachers_keys');
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'position', 'user_information_id', 'departments_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('teacher')
            ->setDescriptionForEvent(function (string $eventName) {
                $userInfo = $this->userInformation ?? $this->temp_user_info ?? null;
                $name = $userInfo ? ($userInfo->first_name.' '.$userInfo->last_name) : 'Unknown';
                $key = "teacher_{$eventName}";

                return "{$key}|{\"name\":\"{$this->code} - {$name}\"}";
            });
    }

    public function tapActivity(\Spatie\Activitylog\Models\Activity $activity, string $eventName)
    {
        if ($eventName === 'deleted') {
            $userInfo = $this->userInformation ?? $this->temp_user_info ?? null;
            if ($userInfo) {
                $attributes = $activity->properties->get('attributes') ?? [];
                $attributes['code'] = $this->code;
                $attributes['name'] = trim($userInfo->first_name.' '.$userInfo->last_name) ?: '—';
                $attributes['email'] = $userInfo->user?->email ?? $userInfo->email ?? '—';
                $attributes['gender'] = $userInfo->gender ?? '—';
                $attributes['dob'] = $userInfo->dob ?? '—';
                $activity->properties = $activity->properties->put('attributes', $attributes);
            }
        }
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
