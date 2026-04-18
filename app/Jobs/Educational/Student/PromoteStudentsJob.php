<?php

namespace App\Jobs\Educational\Student;

use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Student\StudentRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PromoteStudentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $academicYearId;
    protected $semesterId;

    public function __construct($academicYearId, $semesterId)
    {
        $this->academicYearId = $academicYearId;
        $this->semesterId = $semesterId;
    }

    public function handle()
    {
        Log::info("Starting Bulk Promotion Job for AY:{$this->academicYearId}, Sem:{$this->semesterId}");
        
        $cacheKey = "promotion_progress_{$this->academicYearId}_{$this->semesterId}";
        \Illuminate\Support\Facades\Cache::put($cacheKey, ['percent' => 0, 'status' => 'processing'], 3600);

        $students = Student::whereHas('enrollments', function ($q) {
            $q->where('academic_year_id', $this->academicYearId)
              ->where('semester_id', $this->semesterId)
              ->where('status', 'active');
        })->get();

        $total = $students->count();
        if ($total === 0) {
            \Illuminate\Support\Facades\Cache::put($cacheKey, ['percent' => 100, 'status' => 'completed'], 3600);
            return;
        }

        $processed = 0;

        foreach ($students as $student) {
            try {
                DB::transaction(function () use ($student) {
                    $currentEn = StudentEnrollment::where('student_id', $student->id)
                        ->where('academic_year_id', $this->academicYearId)
                        ->where('semester_id', $this->semesterId)
                        ->with(['curriculum', 'academicYear'])
                        ->first();

                    if (!$currentEn) return;

                    $targetCurriculum = $this->calculateNextStep($currentEn);

                    if (!$targetCurriculum) return;

                    $type = ($currentEn->semester_id == 1) ? 'next_semester' : 'next_year';

                    if ($type === 'next_semester') {
                        StudentEnrollment::firstOrCreate([
                            'student_id' => $student->id,
                            'curriculum_id' => $targetCurriculum->id,
                            'academic_year_id' => $targetCurriculum->academic_year_id,
                            'semester_id' => $targetCurriculum->semester_id,
                        ], [
                            'student_registration_id' => $currentEn->student_registration_id,
                            'status' => 'registered',
                            'remarks' => 'Super-Auto Promoted via Job'
                        ]);
                    } else {
                        $prevReg = StudentRegistration::find($currentEn->student_registration_id);
                        $newReg = StudentRegistration::firstOrCreate([
                            'student_id' => $student->id,
                            'academic_year_id' => $targetCurriculum->academic_year_id,
                        ], [
                            'major_degree_level_id' => $targetCurriculum->major_degree_level_id,
                            'year_level' => $targetCurriculum->year_level,
                            'total_fee' => 0,
                            'discount_amount' => $prevReg->discount_amount ?? 0,
                            'scholarship_percentage' => $prevReg->scholarship_percentage ?? 0,
                            'final_fee' => 0,
                            'status' => 'pending'
                        ]);
                        StudentEnrollment::firstOrCreate([
                            'student_id' => $student->id,
                            'curriculum_id' => $targetCurriculum->id,
                        ], [
                            'student_registration_id' => $newReg->id,
                            'semester_id' => $targetCurriculum->semester_id,
                            'academic_year_id' => $targetCurriculum->academic_year_id,
                            'status' => 'registered'
                        ]);
                    }
                });
            } catch (\Exception $e) {
                Log::error("Error promoting student {$student->id}: " . $e->getMessage());
            }

            $processed++;
            $percent = round(($processed / $total) * 100);
            \Illuminate\Support\Facades\Cache::put($cacheKey, [
                'percent' => $percent, 
                'processed' => $processed, 
                'total' => $total,
                'status' => $percent >= 100 ? 'completed' : 'processing'
            ], 3600);
        }

        Log::info("Bulk Promotion Job Finished.");
    }

    private function calculateNextStep($currentEn)
    {
        if (!$currentEn || !$currentEn->curriculum) return null;

        $curr = $currentEn->curriculum;
        $nextSemesterId = ($curr->semester_id == 1) ? 2 : 1;
        $nextYearLevel = ($curr->semester_id == 2) ? $curr->year_level + 1 : $curr->year_level;
        
        $targetAyId = $curr->academic_year_id;
        if ($curr->semester_id == 2) {
            $nextAy = AcademicYear::where('start_date', '>', $currentEn->academicYear->start_date)
                ->orderBy('start_date', 'asc')
                ->first();
            $targetAyId = $nextAy?->id;
        }

        if (!$targetAyId) return null;

        return Curriculum::where([
            'major_degree_level_id' => $curr->major_degree_level_id,
            'academic_year_id' => $targetAyId,
            'semester_id' => $nextSemesterId,
            'shift_id' => $curr->shift_id,
            'year_level' => $nextYearLevel,
            'generation_id' => $curr->generation_id,
        ])->first();
    }
}
