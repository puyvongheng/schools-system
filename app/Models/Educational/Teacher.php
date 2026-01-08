<?php

namespace App\Models\Educational;

use App\Models\UserInformation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Faculty;
use App\Models\Educational\Department;
use App\Models\Educational\Major;
use App\Models\Educational\Subject;
use App\Models\User;



class Teacher extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'user_information_id',
        'school_id',
        'position',
    ];

    protected $casts = [
        'hire_date' => 'date',
    ];


    // Relationships
    public function userInformation()
    {
        return $this->belongsTo(UserInformation::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    // Scope: get only teachers of a given school
    public function scopeBySchool($query, $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }



    public static function createWithUserInformation(?User $user, array $teacherData, array $userInfoData)
    {
        $userId = $user?->id ?? null;

        $userInfo = \App\Models\UserInformation::createForUser($userId, $userInfoData);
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



   



    // ✅ New: Relationship to Subjects
    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'subject_teacher');
    }

    // ✅ New: Relationship to TimeSlots (Many-to-Many via the custom pivot/table)
    public function timeSlots()
    {
        return $this->belongsToMany(TimeSlot::class, 'teacher_teaching_time', 'teacher_id', 'time_slot_id')
            ->withPivot('note')
            ->withTimestamps();
    }

    



}
