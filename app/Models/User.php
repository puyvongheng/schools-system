<?php

namespace App\Models;

use App\Models\Educational\Student\Student;
use App\Models\Educational\Teacher\Teacher;
use App\Models\UserInformation\UserInformation;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, HasPushSubscriptions, HasRoles, LogsActivity, Notifiable;

    protected static function booted()
    {
        static::addGlobalScope(new \App\Models\Scopes\FacultyScope);

        $clearCache = function () {
            \App\Services\CacheHelper::clearKeys('dashboard_data_keys');
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['email'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('user_management')
            ->setDescriptionForEvent(fn(string $eventName) => match ($eventName) {
                'created' => "user_created|{\"email\":\"{$this->email}\"}",
                'updated' => "user_updated|{\"email\":\"{$this->email}\"}",
                'deleted' => "user_deleted|{\"email\":\"{$this->email}\"}",
                default => "user_triggered|{\"event\":\"{$eventName}\",\"email\":\"{$this->email}\"}",
            });
    }

    /**
     * Accessor for user full name from userInformation or email
     */
    public function getNameAttribute(): string
    {
        if ($this->relationLoaded('userInformation') && $this->userInformation) {

            $fullName = trim(($this->userInformation->first_name ?? '') . ' ' . ($this->userInformation->last_name ?? ''));
            if ($fullName !== '') {
                return $fullName;
            }
        }
        return $this->email ?? '';
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'email',
        'password',
        'faculty_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *Column ដែលមិនចង់ឲ្យបង្ហាញពេល JSON response
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Relationships  user 1 have user_information 1
    public function userInformation()
    {
        return $this->hasOne(UserInformation::class, 'user_id', 'id');
    }

    public function faculty()
    {
        return $this->belongsTo(\App\Models\Educational\Structure\Faculty::class, 'faculty_id');
    }

    // 👨‍🏫 User → Teacher (តាមរយៈតារាង UserInformation)
    public function teacher()
    {
        return $this->hasOneThrough(
            Teacher::class,            // 👉 តារាងគោល (គោលដៅ) — ម៉ូឌែលគ្រូ
            UserInformation::class,    // 👉 តារាងកណ្តាល (តភ្ជាប់) — ព័ត៌មានអ្នកប្រើ
            'user_id',                 // 👉 ឈ្មោះសុីមាភ្ជាប់នៅលើតារាង user_information ដែលភ្ជាប់ទៅ users.id
            'user_information_id',     // 👉 ឈ្មោះសុីមាភ្ជាប់នៅលើតារាង teachers ដែលភ្ជាប់ទៅ user_information.id
            'id',                      // 👉 សោសំខាន់នៅលើតារាង users
            'id'                       // 👉 សោសំខាន់នៅលើតារាង user_information
        );
    }

    public function teachers()
    {
        return $this->hasManyThrough(
            Teacher::class,
            UserInformation::class,
            'user_id',               // FK នៅលើ user_information
            'user_information_id',   // FK នៅលើ teachers
            'id',                    // local key នៅលើ users
            'id'                     // local key នៅលើ user_information
        );
    }

    // 👨‍🎓 User → Student (via UserInformation)
    public function student()
    {
        return $this->hasOneThrough(
            Student::class,
            UserInformation::class,
            'user_id',
            'user_information_id',
            'id',
            'id'
        );
    }

    /**
     * Send the password reset notification.
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * Send the email verification notification.
     *
     * @return void
     */
    public function sendEmailVerificationNotification()
    {
        $this->notify(new VerifyEmailNotification);
    }

    // public function getAllowedDataScopeIds(string $scopableType): array
    // {
    //     $roleIds = collect($this->roles)->pluck('id')->toArray();
    //     if (empty($roleIds)) {
    //         return [];
    //     }

    //     $allScopes = \App\Models\RoleDataScope::whereIn('role_id', $roleIds)->get();
    //     if ($allScopes->isEmpty()) {
    //         return [];
    //     }

    //     $explicitIds = $allScopes->where('scopable_type', $scopableType)->pluck('scopable_id')->toArray();

    //     // Infer parent/child relationships based on the requested type
    //     if ($scopableType === \App\Models\Educational\Structure\Faculty::class) {
    //         // Faculties from explicitly allowed Departments
    //         $deptIds = $allScopes->where('scopable_type', \App\Models\Educational\Structure\Department::class)->pluck('scopable_id')->toArray();
    //         $facIdsFromDepts = \App\Models\Educational\Structure\Department::whereIn('id', $deptIds)->pluck('faculty_id')->toArray();

    //         // Faculties from explicitly allowed Majors
    //         $majorIds = $allScopes->where('scopable_type', \App\Models\Educational\Structure\Major::class)->pluck('scopable_id')->toArray();
    //         $facIdsFromMajors = \App\Models\Educational\Structure\Major::whereIn('id', $majorIds)->with('department')->get()->pluck('department.faculty_id')->toArray();

    //         $explicitIds = array_merge($explicitIds, $facIdsFromDepts, $facIdsFromMajors);
    //     }
    //     else if ($scopableType === \App\Models\Educational\Structure\Department::class) {
    //         // Departments from explicitly allowed Majors
    //         $majorIds = $allScopes->where('scopable_type', \App\Models\Educational\Structure\Major::class)->pluck('scopable_id')->toArray();
    //         $deptIdsFromMajors = \App\Models\Educational\Structure\Major::whereIn('id', $majorIds)->pluck('department_id')->toArray();

    //         // Departments from explicitly allowed Faculties (All departments in allowed faculties)
    //         $facIds = $allScopes->where('scopable_type', \App\Models\Educational\Structure\Faculty::class)->pluck('scopable_id')->toArray();
    //         $deptIdsFromFaculties = \App\Models\Educational\Structure\Department::whereIn('faculty_id', $facIds)->pluck('id')->toArray();

    //         $explicitIds = array_merge($explicitIds, $deptIdsFromMajors, $deptIdsFromFaculties);
    //     }
    //     else if ($scopableType === \App\Models\Educational\Structure\Major::class) {
    //         // Majors from explicitly allowed Departments
    //         $deptIds = $allScopes->where('scopable_type', \App\Models\Educational\Structure\Department::class)->pluck('scopable_id')->toArray();
    //         $majorIdsFromDepts = \App\Models\Educational\Structure\Major::whereIn('department_id', $deptIds)->pluck('id')->toArray();

    //         $explicitIds = array_merge($explicitIds, $majorIdsFromDepts);
    //         // Optionally could also infer from Faculty, but typically granting a Faculty grants all its Departments and Majors.
    //         $facIds = $allScopes->where('scopable_type', \App\Models\Educational\Structure\Faculty::class)->pluck('scopable_id')->toArray();
    //         if (!empty($facIds)) {
    //             $majorIdsFromFacs = \App\Models\Educational\Structure\Major::whereHas('department', function($q) use ($facIds) {
    //                 $q->whereIn('faculty_id', $facIds);
    //             })->pluck('id')->toArray();
    //             $explicitIds = array_merge($explicitIds, $majorIdsFromFacs);
    //         }
    //     }
    //     else if ($scopableType === \App\Models\Educational\Structure\MajorDegreeLevel::class) {
    //         // If Major is granted, all its Degree Levels are implicitly granted
    //         $majorIds = $this->getAllowedDataScopeIds(\App\Models\Educational\Structure\Major::class);
    //         if (!empty($majorIds)) {
    //             $mdlIds = \App\Models\Educational\Structure\MajorDegreeLevel::whereIn('major_id', $majorIds)->pluck('id')->toArray();
    //             $explicitIds = array_merge($explicitIds, $mdlIds);
    //         }
    //     }

    //     return array_values(array_unique(array_filter($explicitIds)));
    // }

}
