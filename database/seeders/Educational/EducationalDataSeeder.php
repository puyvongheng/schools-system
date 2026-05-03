<?php

namespace Database\Seeders\Educational;

use Illuminate\Database\Seeder;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\TuitionFee\TuitionFee;
use App\Models\Educational\Timetable\StudyShift;
use App\Models\Educational\Structure\MajorDegreeLevel;

class EducationalDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Academic Year (ឆ្នាំសិក្សា)
        $ay2324 = AcademicYear::updateOrCreate(
            ['name' => '២០២៣-២០២៤'],
            ['generations' => 1, 'start_date' => '2023-10-01', 'end_date' => '2024-09-30', 'status' => false]
        );
        $ay2425 = AcademicYear::updateOrCreate(
            ['name' => '២០២៤-២០២៥'],
            ['generations' => 2, 'start_date' => '2024-10-01', 'end_date' => '2025-09-30', 'status' => true]
        );

        // 2. Semesters (ឆមាស)
        $s1 = Semester::updateOrCreate(
            ['name' => 1, 'academic_year_id' => $ay2425->id],
            ['start_date' => '2024-10-01', 'end_date' => '2025-02-28', 'status' => true]
        );
        $s2 = Semester::updateOrCreate(
            ['name' => 2, 'academic_year_id' => $ay2425->id],
            ['start_date' => '2025-03-01', 'end_date' => '2025-08-30', 'status' => false]
        );

        // 3. Study Shifts (វេនសិក្សា)
        $shiftMorning = StudyShift::updateOrCreate(['name' => 'វេនព្រឹក']);
        $shiftAfternoon = StudyShift::updateOrCreate(['name' => 'វេនរសៀល']);
        $shiftEvening = StudyShift::updateOrCreate(['name' => 'វេនល្ងាច']);

        // 4. Tuition Fees (ថ្លៃសិក្សា)
        // Link to MajorDegreeLevels from previous seeder
        $mdls = MajorDegreeLevel::all();
        foreach ($mdls as $mdl) {
            TuitionFee::updateOrCreate(
                [
                    'major_degree_level_id' => $mdl->id,
                    'academic_year_id' => $ay2425->id,
                    'year_level' => 1
                ],
                [
                    'fee_amount' => $mdl->tuition_fee,
                    'description' => 'ថ្លៃសិក្សាឆ្នាំទី ១ សម្រាប់ ' . $mdl->major?->name,
                    'is_active' => true
                ]
            );
        }

        // 5. Curriculums (កម្មវិធីសិក្សា)
        foreach ($mdls as $mdl) {
            Curriculum::updateOrCreate(
                [
                    'name' => 'កម្មវិធីសិក្សា ' . $mdl->major?->name . ' (ឆ្នាំទី ១)',
                    'major_degree_level_id' => $mdl->id,
                    'academic_year_id' => $ay2425->id,
                    'semester_id' => $s1->id,
                    'shift_id' => $shiftMorning->id,
                ],
                [
                    'year_level' => 1,
                    'max_students' => 30,
                    'group' => 1,
                    'is_active' => true,
                    'generation_id' => $ay2425->id,
                    'price' => $mdl->tuition_fee,
                ]
            );
        }
    }
}
