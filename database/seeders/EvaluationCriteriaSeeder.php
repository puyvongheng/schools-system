<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EvaluationCriteriaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $criteria = [
            ['code' => '2.1', 'question' => 'ការរៀបចំខ្លួន និងការគោរពវិន័យ (Appearance and Discipline)'],
            ['code' => '2.2', 'question' => 'សីលធម៌ និងកាយវិការ (Ethics and Manners)'],
            ['code' => '2.3', 'question' => 'ការត្រៀមកិច្ចតែងការបង្រៀន (Lesson Planning)'],
            ['code' => '2.4', 'question' => 'ការគ្រប់គ្រងថ្នាក់ (Classroom Management)'],
            ['code' => '2.5', 'question' => 'វិធីសាស្ត្របង្រៀន (Teaching Methodology)'],
            // Add more as needed
        ];

        foreach ($criteria as $item) {
            \App\Models\Educational\Evaluation\EvaluationCriteria::updateOrCreate(['code' => $item['code']], $item);
        }
    }
}
