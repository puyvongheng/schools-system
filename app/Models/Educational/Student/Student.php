<?php

namespace App\Models\Educational\Student;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

use App\Models\User;
use App\Models\UserInformation\UserInformation;
use App\Models\Educational\Score\Score;
use App\Models\Educational\Scholarship\Scholarship;
use App\Models\Educational\Scholarship\ScholarshipCandidate;
use App\Models\Educational\Scholarship\StudentScholarship;
use App\Models\Educational\Calendar\AcademicYear;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

enum StudentStatus: string {
    case Active = 'active';
    case Graduated = 'graduated';
    case Dropped = 'dropped';
    case Transferred = 'transferred';
    case Suspended = 'suspended';
}

class Student extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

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
                $name = $this->userInformation ? ($this->userInformation->first_name . ' ' . $this->userInformation->last_name) : 'Unknown';
                $key = "student_{$eventName}";
                return "{$key}|{\"name\":\"{$this->code} - {$name}\"} - 'id :' {$this->id}";
            });
    }

    protected static function booted()
    {
        static::created(function ($student) {
            $student->loadMissing('userInformation');
            $userInfo = $student->userInformation;

            if ($userInfo) {
                $candidate = ScholarshipCandidate::where('first_name', $userInfo->first_name)
                    ->where('last_name', $userInfo->last_name)
                    ->where('latin_first_name', $userInfo->latin_first_name)
                    ->where('latin_last_name', $userInfo->latin_last_name)
                    ->where('gender', $userInfo->gender)
                    ->whereDate('dob', $userInfo->dob)
                    ->where('phone', $userInfo->phone)
                    ->where('is_claimed', false)
                    ->first();

                if ($candidate) {
                    // Link scholarship to student
                    StudentScholarship::create([
                        'student_id' => $student->id,
                        'scholarship_id' => $candidate->scholarship_id,
                        'major_degree_level_id' => $candidate->major_degree_level_id,
                        'status' => 'active',
                        'verified_by' => auth()->id() ?? 1,
                        'verified_at' => now(),
                        'remark' => 'បានគ្រីមពីបេក្ខភាពអាហារូបករណ៍ (ស្វ័យប្រវត្តិ)',
                    ]);

                    // Mark candidate as claimed
                    $candidate->update([
                        'is_claimed' => true,
                        'claimed_at' => now(),
                        'claimed_by_student_id' => $student->id
                    ]);
                }
            }
        });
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

    public function registrations()
    {
        return $this->hasMany(StudentRegistration::class, 'student_id');
    }

    public function latestEnrollment()
    {
        // latestOfMany នឹងទាញយក Enrollment ដែលមាន ID ធំជាងគេ ឬ created_at ថ្មីជាងគេស្វ័យប្រវត្តិ
        return $this->hasOne(StudentEnrollment::class, 'student_id')->latestOfMany();
    }
    public function payments()
    {
        return $this->hasMany(StudentPayment::class, 'student_id');
    }

    public function studentScholarships()
    {
        return $this->hasMany(StudentScholarship::class, 'student_id');
    }

    public function activeScholarship()
    {
        return $this->hasOne(StudentScholarship::class, 'student_id')
            ->where('status', 'active')
            ->with('scholarship');
    }



    public static function createWithUserInformation(User $user, array $stusenData, array $userInfoData)
    {
        $userInfo = UserInformation::createForUser($user->id, $userInfoData);

        $student = self::create(array_merge($stusenData, [
            'user_information_id' => $userInfo->id,
        ]));

        // Check for Scholarship Candidate matching personal info
        $candidate = ScholarshipCandidate::where('first_name', $userInfo->first_name)
            ->where('last_name', $userInfo->last_name)
            ->where('latin_first_name', $userInfo->latin_first_name)
            ->where('latin_last_name', $userInfo->latin_last_name)
            ->where('gender', $userInfo->gender)
            ->whereDate('dob', $userInfo->dob)
            ->where('phone', $userInfo->phone)
            ->where('is_claimed', false)
            ->first();

        if ($candidate) {
            // Link scholarship to student
            StudentScholarship::create([
                'student_id' => $student->id,
                'scholarship_id' => $candidate->scholarship_id,
                'major_degree_level_id' => $candidate->major_degree_level_id,
                'status' => 'active',
                'verified_by' => auth()->id() ?? 1,
                'verified_at' => now(),
                'remark' => 'បានគ្រីមពីបេក្ខភាពអាហារូបករណ៍ (ស្វ័យប្រវត្តិ)',
            ]);

            // Mark candidate as claimed
            $candidate->update([
                'is_claimed' => true,
                'claimed_at' => now(),
                'claimed_by_student_id' => $student->id
            ]);
        }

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
                            \App\Models\UserInformation\Address::where('id', $addressId)->delete();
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





    /**
     * Scope for advanced student filtering.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param array $filters
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeFilter($query, array $filters)
    {
        $query->where(function ($q) use ($filters) {

            // Search by keyword (Code, Name, Phone, Email)
            if (!empty($filters['search'])) {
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
            if (!empty($filters['gender'])) {
                $q->whereHas('userInformation', fn($u) => $u->where('gender', $filters['gender']));
            }

            // Verification Status
            if (!empty($filters['verification_status'])) {
                $q->where('verification_status', $filters['verification_status']);
            }

            // Registration Existence (Financial)
            if (isset($filters['has_register']) && $filters['has_register'] == 1) {
                $q->has('registrations');
            }

            if (isset($filters['no_has_register']) && $filters['no_has_register'] == 1) {
                $q->doesntHave('registrations');
            }

            // Enrollment Existence (Class)
            if (isset($filters['has_enrollment']) && $filters['has_enrollment'] == 1) {
                $q->has('enrollments');
            }

            if (isset($filters['no_enrollment']) && $filters['no_enrollment'] == 1) {
                $q->doesntHave('enrollments');
            }

            // Recency Filter
            if (!empty($filters['is_new_days']) && (int) $filters['is_new_days'] > 0) {
                $q->where('created_at', '>=', now()->subDays((int) $filters['is_new_days']));
            }

            // Date Range
            if (!empty($filters['start_date'])) {
                $q->whereDate('created_at', '>=', $filters['start_date']);
            }
            if (!empty($filters['end_date'])) {
                $q->whereDate('created_at', '<=', $filters['end_date']);
            }

            // Academic Year Filter (Multi-Target: Student Entry, Registration, or Enrollment)
            if (!empty($filters['academic_year_id'])) {
                $ayId = $filters['academic_year_id'];
                $q->where(function ($aq) use ($ayId) {
                    $aq->where('academic_year_id', $ayId) // Student entry year
                        ->orWhereHas('registrations', fn($rq) => $rq->where('academic_year_id', $ayId)) // Financial year
                        ->orWhereHas('enrollments.curriculum', fn($cq) => $cq->where('academic_year_id', $ayId)); // Study year
                });
            }

            // Enrollment Specific Filters
            $enrollmentFilters = ['major_degree_level_id', 'generation_id', 'year_level', 'shifts', 'semesters_id', 'faculty_id', 'department_id'];

            $hasEnrollmentFilter = collect($enrollmentFilters)->some(fn($key) => !empty($filters[$key]));

            if ($hasEnrollmentFilter) {
                $q->whereHas('latestEnrollment.curriculum', function ($e) use ($filters) {
                    $e->when(!empty($filters['year_level']), fn($eq) => $eq->where('year_level', $filters['year_level']));
                    $e->when(!empty($filters['shifts_id']), fn($eq) => $eq->where('shift_id', $filters['shifts_id']));
                    $e->when(!empty($filters['semesters_id']), fn($eq) => $eq->where('semester_id', $filters['semesters_id']));
                    $e->when(!empty($filters['generation_id']), fn($eq) => $eq->where('generation_id', $filters['generation_id']));
                    $e->when(!empty($filters['major_degree_level_id']), fn($eq) => $eq->where('major_degree_level_id', $filters['major_degree_level_id']));
                    
                    // Filter by faculty through major relationship
                    $e->when(!empty($filters['faculty_id']), function ($eq) use ($filters) {
                        $eq->whereHas('majorDegreeLevel.major.department', fn($dq) => $dq->where('faculty_id', $filters['faculty_id']));
                    });
                    
                    // Filter by department through major relationship
                    $e->when(!empty($filters['department_id']), function ($eq) use ($filters) {
                        $eq->whereHas('majorDegreeLevel.major', fn($mq) => $mq->where('department_id', $filters['department_id']));
                    });
                });
            }
        });

        // Sorting Logic
        if (!empty($filters['sort_field']) && !empty($filters['sort_order'])) {
            $field = $filters['sort_field'];
            $order = $filters['sort_order'] === 'ascend' ? 'asc' : 'desc';

            if ($field === 'name') {
                $query->leftJoin('user_information', 'user_information.id', '=', 'students.user_information_id')
                    ->select('students.*')
                    ->orderBy('user_information.first_name', $order)
                    ->orderBy('user_information.last_name', $order);
            } else {
                $query->orderBy('students.' . $field, $order);
            }
        } elseif (empty($filters['sort_field'])) {
            $query->orderBy('students.created_at', 'desc');
        }

        return $query;
    }
}
