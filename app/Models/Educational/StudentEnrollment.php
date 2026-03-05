<?php

namespace App\Models\Educational;



use App\Models\Educational\Student;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Educational\MajorDegreeLevel;

class StudentEnrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'status',
        'curriculum_id',
    ];

    protected $casts = [
        'student_id' => 'integer',
        'curriculum_id' => 'integer',
        'status' => 'string',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];


    public function curriculum()
    {
        return $this->belongsTo(Curriculum::class, 'curriculum_id');
    }

    
    public function generation()
    {
        return $this->belongsTo(AcademicYear::class, 'generation_id');
    }
    public function majorDegreeLevel()
    {
        return $this->belongsTo(MajorDegreeLevel::class);
    }

    // Relationship through curriculum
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


    // 🟢 1 Enrollment ជាកម្មសិទ្ធិរបស់សិស្សម្នាក់
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Fat Model: Handle enrollment business logic
     * @param array $data
     * @return self
     * @throws \Exception
     */
    public static function enrollWithPayment000(array $data)
    {
        $studentId = $data['student_id'];
        $curriculumId = $data['curriculum_id'];
        $shiftId = $data['shift_id'] ?? null;
        $amountDue = $data['amount_due'] ?? 0;

        $curriculum = Curriculum::with(['academicYear', 'majorDegreeLevel'])->findOrFail($curriculumId);

        // Check last enrollment status
        $lastEnrollment = self::where('student_id', $studentId)->whereNotNull('curriculum_id') ->with('curriculum')
            ->orderBy('id', 'desc')
            ->first();


        if ($lastEnrollment && $lastEnrollment->curriculum && $lastEnrollment->curriculum->year_level >= 4) {
            throw new \Exception('សិស្សមានការសិក្សា​រួចហើយឆ្នាំទី៤ មិនអាចបន្ថែមបានទៀតទេ');
        }

        if ($lastEnrollment && $lastEnrollment->curriculum && $lastEnrollment->curriculum->semester_id == $curriculum->semester_id) {
            throw new \Exception('សិស្សមានការសិក្សា​រួចហើយឆមាសទី១ មិនអាចបន្ថែមបានទៀតទេ');
        }
   


        if ($lastEnrollment && $lastEnrollment->status !== 'active') {
            throw new \Exception('❌ មិនអាចចុះឈ្មោះបន្តបានទេ ព្រោះការចុះឈ្មោះចុងក្រោយ មិនទាន់ Active');
        }

        $generation_id = $lastEnrollment->generation_id ?? $data['generation_id'] ?? null;
        if (!$generation_id) {
            $latestGeneration = AcademicYear::latest('id')->first();
            $generation_id = $latestGeneration?->id;
        }



        

        return \Illuminate\Support\Facades\DB::transaction(function () use ($studentId, $curriculumId, $shiftId, $generation_id, $amountDue, $curriculum) {
            // 1. Create Enrollment
            $enrollment = self::create([
                'student_id' => $studentId,
                'curriculum_id' => $curriculumId,
                'status' => 'registered',
            ]);

            if (!$enrollment) {
                throw new \Exception("❌ Enrollment failed.");
            }

            // 2. Create Register
            $register = StudentRegister::create([
                'student_id' => $studentId,
                'student_enrollment_id' => $enrollment->id,
                'tuition_fee' => $amountDue ?: $curriculum->price,
                'status' => 'pending',
            ]);

            if (!$register) {
                throw new \Exception("❌ Failed creating StudentRegister.");
            }
            return $enrollment->load(['curriculum.academicYear', 'curriculum.majorDegreeLevel.major', 'curriculum.studyShift']);
        });
    }


    public static function enrollWithPayment(array $data)
{
    $studentId = $data['student_id'];
    $curriculumId = $data['curriculum_id']; // ឧបមាថាជា Semester 1
    $amountDue = $data['amount_due'] ?? 0;

    // ១. ទាញយក Curriculum ដែល User បានជ្រើសរើស
    $currentCurriculum = Curriculum::findOrFail($curriculumId);

    // ២. ស្វែងរក Curriculum នៃឆមាសបន្ទាប់ (Semester 2) ដែលស្ថិតក្នុងឆ្នាំសិក្សានិងដេប៉ាតឺម៉ង់តែមួយ
    $nextSemesterCurriculum = Curriculum::where('major_degree_level_id', $currentCurriculum->major_degree_level_id)
        ->where('academic_year_id', $currentCurriculum->academic_year_id)
        ->where('year_level', $currentCurriculum->year_level)
        ->where('semester_id', '!=', $currentCurriculum->semester_id) // ឆមាសខុសគ្នា
        ->where('shift_id', $currentCurriculum->shift_id)
        ->first();

    return \Illuminate\Support\Facades\DB::transaction(function () use ($studentId, $currentCurriculum, $nextSemesterCurriculum, $amountDue) {
        
        // បង្កើត Array នៃ Curriculums ដែលត្រូវចុះឈ្មោះ (បើមានឆមាសទី ២ គឺដាក់ចូលទាំង ២)
        $curriculumsToEnroll = collect([$currentCurriculum]);
        if ($nextSemesterCurriculum) {
            $curriculumsToEnroll->push($nextSemesterCurriculum);
        }

        $enrollments = [];

        foreach ($curriculumsToEnroll as $curriculum) {
            // ក. បង្កើត Enrollment
            $enrollment = self::create([
                'student_id'    => $studentId,
                'curriculum_id' => $curriculum->id,
                'status'        => 'registered',
            ]);

            // ខ. បង្កើត Register (វិក្កយបត្របង់ប្រាក់)
            // បើបងចង់ឱ្យតម្លៃ Semester 2 ខុសគ្នា បងអាចដាក់ logic បន្ថែមនៅទីនេះ
            StudentRegister::create([
                'student_id'            => $studentId,
                'student_enrollment_id' => $enrollment->id,
                'tuition_fee'           => $curriculum->price, // ប្រើតម្លៃតាម Curriculum នីមួយៗ
                'status'                => 'pending',
            ]);

            $enrollments[] = $enrollment;
        }

        // Return Enrollment ដំបូងត្រឡប់ទៅវិញ
        return $enrollments[0]->load(['curriculum.academicYear', 'curriculum.majorDegreeLevel.major']);
    });
}

    /**
     * Cascade delete enrollment, its registers and payments.
     * @param int $enrollmentId
     * @return bool|null
     * @throws \Exception
     */
    public static function deleteEnrollment($enrollmentId)
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($enrollmentId) {
            $enrollment = self::with(['registers', 'payments'])->findOrFail($enrollmentId);

            
            // 🧩 លុប Student Registers ទាក់ទងនឹង enrollment នេះ
            if ($enrollment->registers()->exists()) {
                $enrollment->registers()->delete();
            }

            // 💰 លុប Student Payments ទាក់ទងនឹង enrollment នេះ
            if ($enrollment->payments()->exists()) {
                $enrollment->payments()->delete();
            }

            // 🗑️ លុប Enrollment ខ្លួនឯង
            return $enrollment->delete();
        });
    }



    // 🟢 1 Enrollment មានការចុះវគ្គសិក្សាច្រើន
    public function registers()
    {
        return $this->hasMany(StudentRegister::class, 'student_enrollment_id');
    }

    // 🟢 1 Enrollment មានការបង់ប្រាក់ច្រើន (Fix Error)
    public function payments()
    {
        return $this->hasMany(StudentPayment::class, 'student_enrollment_id');
    }




}
