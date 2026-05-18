<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Educational\Evaluation\EvaluationCategory;
use App\Models\Educational\Evaluation\EvaluationCriteria;

class EvaluationCriteriaSeeder extends Seeder
{
    /**
     * Seed official Cambodian university teacher evaluation categories and criteria.
     * Based on MOEYS Higher Education evaluation standards.
     */
    public function run(): void
    {
        $templates = [
            // ── Template 1: Standard University Teacher Evaluation ──
            [
                'category' => [
                    'name'        => 'ទម្រង់វាយតម្លៃគ្រូបង្រៀនស្តង់ដារ (Standard Teacher Evaluation Form)',
                    'description' => 'ទម្រង់វាយតម្លៃស្តង់ដារសម្រាប់មហាវិទ្យាល័យ ផ្អែកលើស្តង់ដាក្រសួងអប់រំជាតិ',
                    'sort_order'  => 1,
                    'is_active'   => true,
                ],
                'criteria' => [
                    // ── Part 1: Punctuality & Professionalism ──
                    ['code' => '1.1', 'question' => 'គ្រូបង្រៀនមកដល់ថ្នាក់រៀនទាន់ពេលវេលា និងទៀងទាត់ (Teacher arrives on time and regularly)',                                         'sort_order' => 1],
                    ['code' => '1.2', 'question' => 'គ្រូបង្រៀនបង្រៀនគ្រប់ម៉ោងប្រចាំសប្តាហ៍ (Teacher teaches all required hours per week)',                                          'sort_order' => 2],
                    ['code' => '1.3', 'question' => 'គ្រូបង្រៀនមានការរៀបចំខ្លួន និងការស្លៀកពាក់សមរម្យ (Teacher has proper appearance and dress code)',                               'sort_order' => 3],
                    ['code' => '1.4', 'question' => 'គ្រូបង្រៀនប្រកបដោយសីលធម៌ and ជំនឿជ្រះថ្លា (Teacher demonstrates professional ethics and integrity)',                         'sort_order' => 4],

                    // ── Part 2: Lesson Preparation & Content ──
                    ['code' => '2.1', 'question' => 'គ្រូបង្រៀនមានកម្មវិធីបង្រៀន (Syllabus) ច្បាស់លាស់ (Teacher has a clear and structured syllabus)',                             'sort_order' => 5],
                    ['code' => '2.2', 'question' => 'គ្រូបង្រៀនរៀបចំឯកសារ និងខ្លឹមសារបង្រៀនទៅតាមកម្មវិធីសិក្សា (Teacher prepares content according to curriculum)',              'sort_order' => 6],
                    ['code' => '2.3', 'question' => 'ខ្លឹមសារបង្រៀនមានភាពទាន់សម័យ និងប្រកបដោយគ្រប់ (Content is up-to-date and comprehensive)',                                   'sort_order' => 7],
                    ['code' => '2.4', 'question' => 'គ្រូបង្រៀនផ្ដល់ឯកសារ ឬ slides ជូនសិស្សសម្រាប់ការរៀន (Teacher provides learning materials or slides)',                       'sort_order' => 8],

                    // ── Part 3: Teaching Methods & Delivery ──
                    ['code' => '3.1', 'question' => 'វិធីសាស្ត្របង្រៀនមានលក្ខណៈសកម្ម ចូលរួម និងទាក់ទាញ (Teaching methods are active, participatory and engaging)',                'sort_order' => 9],
                    ['code' => '3.2', 'question' => 'គ្រូបង្រៀនប្រើប្រាស់ឧបករណ៍ ICT/Technology ក្នុងការបង្រៀន (Teacher uses ICT/Technology tools in teaching)',                   'sort_order' => 10],
                    ['code' => '3.3', 'question' => 'គ្រូបង្រៀនផ្ដល់ឧទាហរណ៍ ករណីស្រាវជ្រាវ ឬករណីពិតប្រាកដ (Teacher provides examples, case studies or real-world cases)',          'sort_order' => 11],
                    ['code' => '3.4', 'question' => 'គ្រូបង្រៀនលើកទឹកចិត្ត និងបើកលទ្ធភាពសំណួរ-ចម្លើយ (Teacher encourages Q&A and student participation)',                         'sort_order' => 12],
                    ['code' => '3.5', 'question' => 'គ្រូបង្រៀនផ្ដល់ assignment ឬ project ដើម្បីបង្ហាញការយល់ (Teacher assigns homework/projects to demonstrate understanding)',      'sort_order' => 13],

                    // ── Part 4: Classroom Management ──
                    ['code' => '4.1', 'question' => 'គ្រូបង្រៀនគ្រប់គ្រង វិន័យ និងសណ្ដាប់ធ្នាប់ក្នុងថ្នាក់បានល្អ (Teacher manages classroom discipline and order effectively)',   'sort_order' => 14],
                    ['code' => '4.2', 'question' => 'គ្រូបង្រៀនប្រាស្រ័យទាក់ទងកណ្ដាលជាមួយសិស្ស (Teacher communicates respectfully with all students)',                              'sort_order' => 15],
                    ['code' => '4.3', 'question' => 'គ្រូបង្រៀនចំណាយពេល វេលាចូលសិក្សាអោយបានស្មើ (Teacher allocates attention fairly to all students)',                            'sort_order' => 16],

                    // ── Part 5: Assessment & Feedback ──
                    ['code' => '5.1', 'question' => 'គ្រូបង្រៀនធ្វើការសាកល្បងអំឡុងពេល និងចុងឆ្នាំយ៉ាងយុត្តិធម៌ (Teacher conducts midterm and final assessments fairly)',          'sort_order' => 17],
                    ['code' => '5.2', 'question' => 'គ្រូបង្រៀនផ្ដល់មតិ feedback ជូនសិស្សជាប្រចាំ (Teacher regularly provides feedback to students)',                              'sort_order' => 18],
                    ['code' => '5.3', 'question' => 'ការបែងចែកពិន្ទុមានភាពបើកចំហ ច្បាស់លាស់ (Grading criteria are transparent and clearly explained)',                           'sort_order' => 19],

                    // ── Part 6: Student Support ──
                    ['code' => '6.1', 'question' => 'គ្រូបង្រៀនអាចទំនាក់ទំនងក្រៅម៉ោងសិក្សា (Teacher is accessible outside of class hours)',                                        'sort_order' => 20],
                    ['code' => '6.2', 'question' => 'គ្រូបង្រៀនផ្ដល់ការណែនាំ ការប្រឹក្សា ជូនសិស្ស (Teacher provides guidance and counseling to students)',                         'sort_order' => 21],
                    ['code' => '6.3', 'question' => 'ឱ្យពិន្ទុជារួម (Overall Satisfaction Score)',                                                                                   'sort_order' => 22],
                ],
            ],

            // ── Template 2: Quick Evaluation (Short Form) ──
            [
                'category' => [
                    'name'        => 'ទម្រង់វាយតម្លៃខ្លី (Quick Evaluation - Short Form)',
                    'description' => 'ទម្រង់វាយតម្លៃខ្លីៗសម្រាប់ការប្រមូលទិន្នន័យរហ័ស',
                    'sort_order'  => 2,
                    'is_active'   => true,
                ],
                'criteria' => [
                    ['code' => 'Q1', 'question' => 'គ្រូបង្រៀនមកដល់ថ្នាក់ទាន់ពេល (Teacher arrives on time)',                                                                       'sort_order' => 1],
                    ['code' => 'Q2', 'question' => 'វិធីបង្រៀនច្បាស់ ហើយមានភាពទាក់ទាញ (Teaching is clear and engaging)',                                                           'sort_order' => 2],
                    ['code' => 'Q3', 'question' => 'គ្រូបង្រៀនគោរពសិស្ស និងបើកឱ្យចូលរួម (Teacher respects students and encourages participation)',                                'sort_order' => 3],
                    ['code' => 'Q4', 'question' => 'ឯកសារ/ខ្លឹមសារបង្រៀនមានប្រយោជន៍ (Teaching content/materials are useful)',                                                    'sort_order' => 4],
                    ['code' => 'Q5', 'question' => 'ការវាយតម្លៃជារួម (Overall rating of the teacher)',                                                                              'sort_order' => 5],
                ],
            ],
        ];

        foreach ($templates as $templateData) {
            // Create or update the category
            $category = EvaluationCategory::updateOrCreate(
                ['name' => $templateData['category']['name']],
                $templateData['category']
            );

            // Create or update criteria linked to this category
            foreach ($templateData['criteria'] as $criterionData) {
                EvaluationCriteria::updateOrCreate(
                    ['code' => $criterionData['code'], 'category_id' => $category->id],
                    [
                        'category_id' => $category->id,
                        'question'    => $criterionData['question'],
                        'sort_order'  => $criterionData['sort_order'],
                        'is_active'   => true,
                    ]
                );
            }
        }

        $this->command->info('✅ Evaluation Criteria seeded successfully!');
        $this->command->info('   → Template 1: Standard (22 criteria)');
        $this->command->info('   → Template 2: Quick Short Form (5 criteria)');
    }
}
