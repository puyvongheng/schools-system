<?php

namespace App\Models\Educational;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

use App\Models\{User, UserInformation};
use App\Models\Educational\Score\Score;

use Illuminate\Support\Facades\DB; // ✅ ADD THIS

class Student extends Model
{
    use HasFactory;

    protected $table = 'students';

    protected $fillable = [
        'code',
        'user_information_id',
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
        return $this->hasMany(Score::class, 'student_id');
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
        return $this->hasMany(StudentPayment::class, 'student_id');
    }



    public static function createWithUserInformation(User $user, array $stusenData, array $userInfoData)
    {
        $userInfo = UserInformation::createForUser($user->id, $userInfoData);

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

    public function attendances()
    {
        // student_attendances has student_enrollment_id (not student_id)
        // chain: students.id → student_enrollments.student_id → student_attendances.student_enrollment_id
        return $this->hasManyThrough(
            StudentAttendance::class,
            StudentEnrollment::class,
            'student_id',           // FK on student_enrollments pointing to students
            'student_enrollment_id', // FK on student_attendances pointing to student_enrollments
            'id',                   // local key on students
            'id'                    // local key on student_enrollments
        );
    }


    public function deleteWithUserInformation(): void
    {
        DB::transaction(function () {

            $userInfo = $this->userInformation;

            if ($userInfo) {

                // ✅ 1. Delete avatar & cover files
                foreach (['avatar', 'cover'] as $file) {
                    if ($userInfo->$file && Storage::disk('public')->exists($userInfo->$file)) {
                        Storage::disk('public')->delete($userInfo->$file);
                    }
                }


                // ✅ 0. Delete student document + files
                if ($this->document) {
                    foreach (
                        [
                            'identity_card_photo',
                            'high_school_diploma_image'
                        ] as $docFile
                    ) {
                        if (
                            $this->document->$docFile &&
                            Storage::disk('public')->exists($this->document->$docFile)
                        ) {
                            Storage::disk('public')->delete($this->document->$docFile);
                        }
                    }
                    $this->document->delete();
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

                        if (!$isUsedElsewhere) {
                            \App\Models\Address::where('id', $addressId)->delete();
                        }
                    }
                }


                $user = $userInfo->user;
                $userInfo->delete();


                if ($user) {
                    $hasStudent = $user->student()->exists();
                    $hasTeacher = $user->teacher()->exists();

                    if (!$hasStudent && !$hasTeacher) {
                        $user->delete();
                    }
                }
            }

            $this->delete();
        });
    }





    }
