<?php

namespace App\Models\Educational\Student;

use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Score\Score;
use App\Models\User;
use App\Models\UserInformation\UserInformation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

enum StudentStatus: string
{
    case Active = 'active';
    case Graduated = 'graduated';
    case Dropped = 'dropped';
    case Transferred = 'transferred';
    case Suspended = 'suspended';
}

class Student extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected static function booted()
    {
        static::deleting(function ($student) {
            $student->temp_user_info = $student->userInformation;
        });

        $clearCache = function ($student) {
            \App\Services\CacheHelper::clearKeys('dashboard_data_keys');
            \App\Services\CacheHelper::clearKeys('evaluation_dashboard_keys');
            $userId = $student->user_id;
            if ($userId) {
                \App\Services\CacheHelper::clearKeys("student_dashboard_{$userId}_keys");
            }
        };

        static::saved($clearCache);
        static::deleted($clearCache);
        static::restored($clearCache);
    }

    protected $table = 'students';

    protected $fillable = [
        'code',
        'user_information_id',
        'academic_year_id',
        'generation_id',
        'status',
    ];

    protected $casts = [
        'code' => 'string',
        'user_information_id' => 'integer',
        'academic_year_id' => 'integer',
        'generation_id' => 'integer',
        'status' => StudentStatus::class,
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'academic_year_id', 'generation_id', 'status', 'verification_status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('student')
            ->setDescriptionForEvent(function (string $eventName) {
                $userInfo = $this->userInformation ?? $this->temp_user_info ?? null;
                $name = $userInfo ? ($userInfo->first_name.' '.$userInfo->last_name) : 'Unknown';
                $key = "student_{$eventName}";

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

    protected $appends = ['is_new'];

    public function getIsNewAttribute()
    {
        return $this->created_at ? $this->created_at->gt(now()->subDays(7)) : false;
    }

    // 1–1 Education
    public function education()
    {
        return $this->hasOne(StudentEducation::class);
    }

    // 1–1 Documents
    public function document()
    {
        return $this->hasOne(StudentDocument::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(
            AcademicYear::class,
            'academic_year_id'
        );
    }

    public function generation()
    {
        return $this->belongsTo(AcademicYear::class, 'generation_id');
    }

    // ✅ ព័ត៌មានផ្ទាល់ខ្លួន
    public function userInformation()
    {
        return $this->belongsTo(UserInformation::class, 'user_information_id');
    }

    public function scores()
    {
        return $this->hasManyThrough(
            Score::class,
            StudentEnrollment::class,
            'student_id',            // FK on student_enrollments
            'student_enrollment_id', // FK on scores
            'id',                    // Local key on students
            'id'                     // Local key on student_enrollments
        );
    }

    // 🧩 ទំនាក់ទំនងទៅនឹងការចុះឈ្មោះសិក្សា
    public function enrollments()
    {
        return $this->hasMany(StudentEnrollment::class, 'student_id');
    }

    public function latestEnrollment()
    {
        // latestOfMany នឹងទាញយក Enrollment ដែលមាន ID ធំជាងគេ ឬ created_at ថ្មីជាងគេស្វ័យប្រវត្តិ
        return $this->hasOne(StudentEnrollment::class, 'student_id')->latestOfMany();
    }

    public static function createWithUserInformation(User $user, array $stusenData, array $userInfoData)
    {
        $userInfo = UserInformation::createForUser($user->id, $userInfoData);

        $student = self::create(array_merge($stusenData, [
            'user_information_id' => $userInfo->id,
        ]));

        return $student;
    }

    public function updateWithUserInformation(array $stusenData, ?array $userInfoData = null)
    {
        $this->update($stusenData);

        if ($userInfoData && $this->userInformation) {
            $this->userInformation->updateForUser($userInfoData);
        }

        return $this;
    }

    public function deleteWithUserInformation(): void
    {
        DB::transaction(function () {
            // Keep user information in memory for the activity log before deleting it
            $this->temp_user_info = $this->userInformation;

            $userInfo = $this->userInformation;

            if ($userInfo) {

                // ✅ 1. Delete avatar & cover files
                foreach (['avatar', 'cover'] as $file) {
                    if ($userInfo->$file && Storage::disk('public')->exists($userInfo->$file)) {
                        Storage::disk('public')->delete($userInfo->$file);
                    }
                }

                // ✅ 2. Delete addresses ONLY if not used elsewhere
                foreach (['birth_address_id', 'current_address_id'] as $addressField) {
                    $addressId = $userInfo->$addressField;
                    if ($addressId) {
                        $isUsedElsewhere = UserInformation::where('id', '!=', $userInfo->id)
                            ->where(function ($q) use ($addressId) {
                                $q->where('birth_address_id', $addressId)
                                    ->orWhere('current_address_id', $addressId);
                            })
                            ->exists();

                        if (! $isUsedElsewhere) {
                            \App\Models\UserInformation\Address::where('id', $addressId)->delete();
                        }
                    }
                }

                $user = $userInfo->user;
                $userInfo->delete();
                if ($user) {
                    $hasStudent = $user->student()->exists();
                    $hasTeacher = $user->teacher()->exists();

                    if (! $hasStudent && ! $hasTeacher) {
                        $user->delete();
                    }
                }
            }

            $this->delete();
        });
    }

    /**
     * Scope for advanced student filtering.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeFilter($query, array $filters)
    {
        $query->where(function ($q) use ($filters) {

            // Search by keyword (Code, Name, Phone, Email)
            if (! empty($filters['search'])) {
                $raw = $filters['search'];
                $searchTerm = mb_strtolower(preg_replace('/\s+/', '', $raw));

                $q->where(function ($sq) use ($searchTerm) {
                    $sq->whereRaw('LOWER(code) LIKE ?', ["%{$searchTerm}%"])
                        ->orWhereHas('userInformation', function ($u) use ($searchTerm) {
                            $u->where(function ($uq) use ($searchTerm) {
                                $uq->whereRaw('LOWER(first_name) LIKE ?', ["%{$searchTerm}%"])
                                    ->orWhereRaw('LOWER(last_name) LIKE ?', ["%{$searchTerm}%"])
                                    ->orWhereRaw('LOWER(latin_first_name) LIKE ?', ["%{$searchTerm}%"])
                                    ->orWhereRaw('LOWER(latin_last_name) LIKE ?', ["%{$searchTerm}%"])
                                    ->orWhereRaw('phone LIKE ?', ["%{$searchTerm}%"])
                                    ->orWhereRaw("LOWER(REPLACE(CONCAT_WS('', COALESCE(first_name, ''), COALESCE(last_name, '')), ' ', '')) LIKE ?", ["%{$searchTerm}%"])
                                    ->orWhereRaw("LOWER(REPLACE(CONCAT_WS('', COALESCE(latin_first_name, ''), COALESCE(latin_last_name, '')), ' ', '')) LIKE ?", ["%{$searchTerm}%"]);
                            })->orWhereHas('user', function ($us) use ($searchTerm) {
                                $us->whereRaw('LOWER(email) LIKE ?', ["%{$searchTerm}%"]);
                            });
                        });
                });
            }

            // Gender Filter
            if (! empty($filters['gender'])) {
                $q->whereHas('userInformation', fn ($u) => $u->where('gender', $filters['gender']));
            }

            // Verification Status
            if (! empty($filters['verification_status'])) {
                $q->where('verification_status', $filters['verification_status']);
            }

            // Enrollment Existence (Class)
            if (isset($filters['has_enrollment']) && $filters['has_enrollment'] == 1) {
                $q->has('enrollments');
            }

            if (isset($filters['no_enrollment']) && $filters['no_enrollment'] == 1) {
                $q->doesntHave('enrollments');
            }

            // Recency Filter
            if (! empty($filters['is_new_days']) && (int) $filters['is_new_days'] > 0) {
                $q->where('created_at', '>=', now()->subDays((int) $filters['is_new_days']));
            }

            // Date Range
            if (! empty($filters['start_date'])) {
                $q->whereDate('created_at', '>=', $filters['start_date']);
            }
            if (! empty($filters['end_date'])) {
                $q->whereDate('created_at', '<=', $filters['end_date']);
            }

            // Academic Year Filter (Multi-Target: Student Entry, Registration, or Enrollment)
            if (! empty($filters['academic_year_id'])) {
                $ayId = $filters['academic_year_id'];
                $q->where(function ($aq) use ($ayId) {
                    $aq->where('academic_year_id', $ayId) // Student entry year
                        ->orWhereHas('enrollments.curriculum', fn ($cq) => $cq->where('academic_year_id', $ayId)); // Study year
                });
            }

            // Enrollment Specific Filters
            $enrollmentFilters = ['major_degree_level_id', 'generation_id', 'year_level', 'shifts_id', 'semesters_id', 'faculty_id', 'department_id'];

            $hasEnrollmentFilter = collect($enrollmentFilters)->some(fn ($key) => ! empty($filters[$key]));

            if ($hasEnrollmentFilter) {
                $q->whereHas('enrollments.curriculum', function ($e) use ($filters) {
                    $e->when(! empty($filters['year_level']), fn ($eq) => $eq->where('year_level', $filters['year_level']));
                    $e->when(! empty($filters['shifts_id']), fn ($eq) => $eq->where('shift_id', $filters['shifts_id']));
                    $e->when(! empty($filters['semesters_id']), fn ($eq) => $eq->where('semester_id', $filters['semesters_id']));
                    $e->when(! empty($filters['generation_id']), fn ($eq) => $eq->where('generation_id', $filters['generation_id']));
                    $e->when(! empty($filters['major_degree_level_id']), fn ($eq) => $eq->where('major_degree_level_id', $filters['major_degree_level_id']));

                    // Filter by faculty through major relationship
                    $e->when(! empty($filters['faculty_id']), function ($eq) use ($filters) {
                        $eq->whereHas('majorDegreeLevel.major.department', fn ($dq) => $dq->where('faculty_id', $filters['faculty_id']));
                    });

                    // Filter by department through major relationship
                    $e->when(! empty($filters['department_id']), function ($eq) use ($filters) {
                        $eq->whereHas('majorDegreeLevel.major', fn ($mq) => $mq->where('department_id', $filters['department_id']));
                    });
                });
            }
        });

        // Sorting Logic
        if (! empty($filters['sort_field']) && ! empty($filters['sort_order'])) {
            $field = $filters['sort_field'];
            $order = $filters['sort_order'] === 'ascend' ? 'asc' : 'desc';

            if ($field === 'name') {
                $query->leftJoin('user_information', 'user_information.id', '=', 'students.user_information_id')
                    ->select('students.*')
                    ->orderBy('user_information.first_name', $order)
                    ->orderBy('user_information.last_name', $order);
            } else {
                $query->orderBy('students.'.$field, $order);
            }
        } elseif (empty($filters['sort_field'])) {
            $query->orderBy('students.created_at', 'desc');
        }

        return $query;
    }
}
