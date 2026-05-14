<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EvaluationTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Create the Template (Category)
        $template = \App\Models\Educational\Evaluation\EvaluationCategory::create([
            'name' => 'ស្តង់ដាក្រសួរង ២០២១ (Ministry Standards 2021)',
            'description' => 'ស្តង់ដាជាតិសម្រាប់វាយតម្លៃការបង្រៀនរបស់គ្រូបង្រៀនថ្នាក់ឧត្តមសិក្សា',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // 2. Add Example Criteria
        $criteria = [
            [
                'code' => '1.1',
                'question' => 'គ្រូបង្រៀនមកដល់ថ្នាក់រៀនទាន់ពេលវេលា និងទៀងទាត់ (Teacher arrives on time and regularly)',
                'sort_order' => 1,
            ],
            [
                'code' => '1.2',
                'question' => 'គ្រូបង្រៀនមានការត្រៀមកិច្ចតែងការបង្រៀនបានល្អ (Teacher has well-prepared lesson plans)',
                'sort_order' => 2,
            ],
            [
                'code' => '2.1',
                'question' => 'វិធីសាស្ត្របង្រៀនមានលក្ខណៈសកម្ម និងទាក់ទាញ (Teaching methods are active and engaging)',
                'sort_order' => 3,
            ],
            [
                'code' => '2.2',
                'question' => 'គ្រូបង្រៀនប្រើប្រាស់សម្ភារៈឧបទេស និងបច្ចេកវិទ្យាក្នុងការបង្រៀន (Teacher uses teaching aids and technology)',
                'sort_order' => 4,
            ],
            [
                'code' => '3.1',
                'question' => 'ការគ្រប់គ្រងវិន័យ និងសណ្តាប់ធ្នាប់ក្នុងថ្នាក់រៀន (Classroom discipline and order management)',
                'sort_order' => 5,
            ],
        ];

        foreach ($criteria as $item) {
            \App\Models\Educational\Evaluation\EvaluationCriteria::updateOrCreate(
                ['code' => $item['code']],
                [
                    'category_id' => $template->id,
                    'question' => $item['question'],
                    'sort_order' => $item['sort_order'],
                    'is_active' => true,
                ]
            );
        }
    }
}
