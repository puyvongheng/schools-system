<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Models\User;



class Student extends Model
{
    use HasFactory;

    protected $table = 'students';

    protected $fillable = [
        'code',
        'user_information_id',
        'school_id',
        'student_type',
        'academic_year_id',
        'generation_id',
        'status',
    ];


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
            \App\Models\Educational\AcademicYear::class,
            'academic_year_id'
        );
    }

    public function generation()
    {
        return $this->belongsTo(\App\Models\Educational\Generation::class, 'generation_id');
    }

    public function school()
    {
        return $this->belongsTo(\App\Models\Educational\School::class, 'school_id');
    }
    
    // ✅ ព័ត៌មានផ្ទាល់ខ្លួន
    public function userInformation()
    {
        return $this->belongsTo(\App\Models\UserInformation::class, 'user_information_id');
    }


    public function scores()
    {
        return $this->hasMany(\App\Models\Educational\Score\Score::class, 'student_id');
    }


    // ✅ អាហារូបករណ៍
    public function scholarships()
    {
        return $this->hasMany(\App\Models\Educational\StudentScholarship::class, 'student_id');
    }

    // ✅ ឪពុកម្តាយ
    public function parents()
    {
        return $this->hasMany(\App\Models\Educational\StudentParent::class, 'student_id');
    }

    public function mom()
    {
        return $this->hasOne(\App\Models\Educational\StudentParent::class, 'student_id')
            ->where('type', 'mom')
            ->with('userInformation');
    }



    public function dad()
    {
        return $this->hasOne(\App\Models\Educational\StudentParent::class, 'student_id')
            ->where('type', 'dad')
            ->with('userInformation');
    }

    // ✅ ប្រវត្តិផ្ទេរ
    public function transfers()
    {
        return $this->hasMany(\App\Models\Educational\StudentTransfer::class, 'student_id');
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


    // 🧩 ទំនាក់ទំនងទៅនឹងការចុះវគ្គសិក្សា (Student Register)
    public function registers()
    {
        return $this->hasMany(StudentRegister::class, 'student_id');
    }

    public function latestRegister()
    {
        return $this->hasOne(StudentRegister::class , 'student_id')->latestOfMany();
    }




    // ✅ ការបង់ប្រាក់
    public function payments()
    {
        return $this->hasMany(\App\Models\Educational\StudentPayment::class, 'student_id');
    }



    public static function createWithUserInformation(User $user, array $stusenData, array $userInfoData)
    {
        $userInfo = \App\Models\UserInformation::createForUser($user->id, $userInfoData);

        return self::create(array_merge($stusenData, [
            'user_information_id' => $userInfo->id,
          //  'user_id' => $user->id,
        ]));
    }



    public function updateWithUserInformation(array $stusenData, ?array $userInfoData = null)
    {
        $this->update($stusenData);

        if ($userInfoData && $this->userInformation) {
            $this->userInformation->updateForUser($userInfoData);
        }
        return $this;
    }









    // Delete student with related files
    public function deleteWithUserInformation()
    {
        if ($this->userInformation) {
            if ($this->userInformation->avatar) {
                Storage::disk('public')->delete($this->userInformation->avatar);
            }
            if ($this->userInformation->cover) {
                Storage::disk('public')->delete($this->userInformation->cover);
            }
            $this->userInformation->delete();
        }

        $this->delete();
    }

    
}
