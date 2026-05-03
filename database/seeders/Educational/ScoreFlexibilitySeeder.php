<?php

namespace Database\Seeders\Educational;

use Illuminate\Database\Seeder;
use App\Models\Educational\Score\ScorePeriod;
use App\Models\Educational\Score\ScoreFormula;
use App\Models\Educational\Calendar\AcademicYear;
use Carbon\Carbon;

class ScoreFlexibilitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Get current academic year
        $activeAY = AcademicYear::where('status', true)->first() ?? AcademicYear::first();
        
        if (!$activeAY) {
            $this->command->warn('No Academic Year found. Skipping ScoreFlexibilitySeeder.');
            return;
        }

        $this->command->info("Seeding data for Academic Year: {$activeAY->name}");

        // 2. Seed Score Periods (Monthly + Semester)
        $periods = [
            [
                'name' => 'Semester 1 (ឆមាសទី១)',
                'type' => 'semester',
                'start_date' => $activeAY->start_date,
                'end_date' => Carbon::parse($activeAY->start_date)->addMonths(5),
                'academic_year_id' => $activeAY->id,
            ],
            [
                'name' => 'Semester 2 (ឆមាសទី២)',
                'type' => 'semester',
                'start_date' => Carbon::parse($activeAY->start_date)->addMonths(6),
                'end_date' => $activeAY->end_date,
                'academic_year_id' => $activeAY->id,
            ],
            [
                'name' => 'October (តុលា)',
                'type' => 'monthly',
                'start_date' => Carbon::parse($activeAY->start_date)->startOfMonth(),
                'end_date' => Carbon::parse($activeAY->start_date)->endOfMonth(),
                'academic_year_id' => $activeAY->id,
            ],
            [
                'name' => 'November (វិច្ឆិកា)',
                'type' => 'monthly',
                'start_date' => Carbon::parse($activeAY->start_date)->addMonth()->startOfMonth(),
                'end_date' => Carbon::parse($activeAY->start_date)->addMonth()->endOfMonth(),
                'academic_year_id' => $activeAY->id,
            ],
            [
                'name' => 'December (ធ្នូ)',
                'type' => 'monthly',
                'start_date' => Carbon::parse($activeAY->start_date)->addMonths(2)->startOfMonth(),
                'end_date' => Carbon::parse($activeAY->start_date)->addMonths(2)->endOfMonth(),
                'academic_year_id' => $activeAY->id,
            ],
        ];

        foreach ($periods as $period) {
            ScorePeriod::updateOrCreate(
                ['name' => $period['name'], 'academic_year_id' => $period['academic_year_id']],
                $period
            );
        }

        // 3. Seed Score Formulas
        $formulas = [
            [
                'name' => 'Standard Higher Ed (10/20/30/40)',
                'formula' => 'attendance*0.1 + quiz*0.2 + midterm*0.3 + final*0.4',
                'description' => 'វត្តមាន ១០%, កិច្ចការ ២០%, ពាក់កណ្តាលឆមាស ៣០%, បញ្ចប់ឆមាស ៤០%',
            ],
            [
                'name' => 'Short Course (Attendance + Final)',
                'formula' => 'attendance*0.2 + final*0.8',
                'description' => 'វត្តមាន ២០%, ប្រឡងបញ្ចប់ ៨០%',
            ],
            [
                'name' => 'Basic K12 (Monthly)',
                'formula' => 'attendance*0.1 + homework*0.3 + monthly_test*0.6',
                'description' => 'វត្តមាន ១០%, កិច្ចការផ្ទះ ៣០%, តេស្តប្រចាំខែ ៦០%',
            ],
        ];

        foreach ($formulas as $formula) {
            ScoreFormula::updateOrCreate(
                ['name' => $formula['name']],
                $formula
            );
        }

        $this->command->info('ScoreFlexibilitySeeder completed successfully.');
    }
}
