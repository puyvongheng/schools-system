<?php

namespace App\Models\Educational\Student;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\TuitionFee\TuitionFee;
use App\Models\Educational\Calendar\{AcademicYear, Semester};

enum EnrollmentStatus: string {
    case Pending = 'pending';
    case Registered = 'registered';
    case Active = 'active';
    case Graduated = 'graduated';
    case Dropped = 'dropped';
    case Transferred = 'transferred';
    case Suspended = 'suspended';
}

class StudentEnrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'curriculum_id',
        'academic_year_id',
        'semester_id',
        'remarks',
        'status',

        'student_registration_id',
    ];

    protected $casts = [
        'student_id' => 'integer',
        'curriculum_id' => 'integer',
        'semester_id' => 'integer',
        'academic_year_id' => 'integer',
        'status' => EnrollmentStatus::class,
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = ['academic_year', 'major', 'shift'];

    public function registration()
    {
        return $this->belongsTo(StudentRegistration::class, 'student_registration_id');
    }

    public function curriculum()
    {
        return $this->belongsTo(Curriculum::class, 'curriculum_id');
    }

    public function generation()
    {
        return $this->belongsTo(\App\Models\Educational\Calendar\AcademicYear::class, 'generation_id');
    }

    public function majorDegreeLevel()
    {
        return $this->belongsTo(MajorDegreeLevel::class);
    }

    public function getAcademicYearAttribute()
    {
        return $this->curriculum?->academicYear;
    }

    public function getMajorAttribute()
    {
        return $this->curriculum?->majorDegreeLevel?->major;
    }

    public function getShiftAttribute()
    {
        return $this->curriculum?->studyShift;
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(\App\Models\Educational\Calendar\AcademicYear::class, 'academic_year_id');
    }

    public static function enrollWithPayment(array $data)
    {
        $studentId = $data['student_id'];
        $curriculumId = $data['curriculum_id'];
        $amountDue = $data['amount_due'] ?? 0;
        
        $semesterId = $data['semester_id'] ?? null;
        $academicYearId = $data['academic_year_id'] ?? null;
        $totalFee = $data['total_fee_to_pay'] ?? 0;
        $discount = $data['discount'] ?? 0;
        $finalFee = $data['final_fee'] ?? 0;
        $remarks = $data['remarks'] ?? null;
        $currentCurriculum = Curriculum::findOrFail($curriculumId);
        $nextSemesterCurriculum = Curriculum::where('major_degree_level_id', $currentCurriculum->major_degree_level_id)
            ->where('academic_year_id', $currentCurriculum->academic_year_id)
            ->where('year_level', $currentCurriculum->year_level)
            ->where('semester_id', '!=', $currentCurriculum->semester_id)
            ->where('shift_id', $currentCurriculum->shift_id)
            ->first();

        return \Illuminate\Support\Facades\DB::transaction(function () use ($studentId, $currentCurriculum, $nextSemesterCurriculum, $amountDue, $semesterId, $academicYearId, $totalFee, $discount, $finalFee, $remarks) {
            
            $academicYearId = $academicYearId ?? $currentCurriculum->academic_year_id;
            $majorDegreeLevelId = $currentCurriculum->major_degree_level_id;

            $masterFee = TuitionFee::where([
                'major_degree_level_id' => $majorDegreeLevelId,
                'academic_year_id' => $academicYearId,
                'year_level' => $currentCurriculum->year_level,
                'is_active' => true,
            ])->first();

            $totalYearlyFee = $masterFee ? $masterFee->fee_amount : $totalFee;

            // ២. រក្សាទុក ឬធ្វើបច្ចុប្បន្នភាពកញ្ចប់ឆ្នាំសិក្សា (Registration Snapshot)
            $registration = StudentRegistration::firstOrCreate(
                [
                    'student_id' => $studentId,
                    'academic_year_id' => $academicYearId,
                    'major_degree_level_id' => $majorDegreeLevelId,
                ],
                [
                    'total_fee' => $totalYearlyFee,
                    'discount_amount' => $discount,
                    'scholarship_percentage' => ($totalYearlyFee > 0) ? ($discount / $totalYearlyFee * 100) : 0,
                    'final_fee' => $totalYearlyFee - $discount,
                    'status' => 'active',
                    'payment_term' => 'semester',
                ]
            );

            $curriculumsToEnroll = collect([$currentCurriculum]);
            if ($nextSemesterCurriculum) {
                $curriculumsToEnroll->push($nextSemesterCurriculum);
            }

            $enrollments = [];

            foreach ($curriculumsToEnroll as $curriculum) {
                $enrollment = self::create([
                    'student_id'              => $studentId,
                    'student_registration_id' => $registration->id,
                    'curriculum_id'           => $curriculum->id,
                    'semester_id'             => $semesterId ?? $curriculum->semester_id,
                    'academic_year_id'        => $academicYearId ?? $curriculum->academic_year_id,
                    'remarks'                 => $remarks,
                    'status'                  => 'registered',
                ]);

                $enrollments[] = $enrollment;
            }

            if ($amountDue > 0) {
                StudentPayment::create([
                    'student_id' => $studentId,
                    'student_registration_id' => $registration->id,
                    'student_enrollment_id' => $enrollments[0]->id,
                    'amount_due' => $registration->final_fee,
                    'amount_paid' => $amountDue,
                    'balance' => $registration->final_fee - $amountDue,
                    'payment_status' => ($amountDue >= $registration->final_fee) ? 'paid' : 'partial',
                    'transaction_ref' => 'PAY-' . strtoupper(uniqid()),
                    'payment_date' => now(),
                    'billing_cycle' => 'other',
                ]);
            }

            return $enrollments[0]->load(['curriculum.academicYear', 'curriculum.majorDegreeLevel.major', 'registration']);
        });
    }

    public static function deleteEnrollment($enrollmentId)
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($enrollmentId) {
            $enrollment = self::findOrFail($enrollmentId);
            $enrollment->payments()->delete();
            $enrollment->scores()->delete();
            return $enrollment->delete();
        });
    }

    public function payments()
    {
        return $this->hasMany(StudentPayment::class, 'student_enrollment_id');
    }



    public function scores()
    {
        return $this->hasMany(\App\Models\Educational\Score\Score::class, 'student_enrollment_id');
    }

    protected static function booted()
    {
        // Automation handled in enrollWithPayment
    }
}
