<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Educational\TuitionFee;
use App\Models\Educational\Major;
use App\Models\Educational\AcademicYear;

class TuitionFeeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $itMajor = Major::where('name', 'like', '%IT%')->first();
        $englishMajor = Major::where('name', 'like', '%English%')->first();
        
        // Find academic year
        $academicYear = AcademicYear::where('name', '2024-2025')->first() ?? AcademicYear::first();
        $degreeLevel = \App\Models\Educational\DegreeLevel::first();

        if ($itMajor && $academicYear && $degreeLevel) {
            TuitionFee::updateOrCreate(
                ['major_id' => $itMajor->id, 'degree_level_id' => $degreeLevel->id, 'academic_year_id' => $academicYear->id, 'year_level' => 1],
                ['fee_amount' => 500.00, 'description' => 'IT Year 1 Fee']
            );

            TuitionFee::updateOrCreate(
                ['major_id' => $itMajor->id, 'degree_level_id' => $degreeLevel->id, 'academic_year_id' => $academicYear->id, 'year_level' => 2],
                ['fee_amount' => 550.00, 'description' => 'IT Year 2 Fee']
            );
        }

        if ($englishMajor && $academicYear && $degreeLevel) {
            TuitionFee::updateOrCreate(
                ['major_id' => $englishMajor->id, 'degree_level_id' => $degreeLevel->id, 'academic_year_id' => $academicYear->id, 'year_level' => 1],
                ['fee_amount' => 450.00, 'description' => 'English Year 1 Fee']
            );
        }
    }
}
