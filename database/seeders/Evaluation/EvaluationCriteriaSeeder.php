<?php

namespace Database\Seeders;

use App\Models\Educational\Evaluation\EvaluationCategory;
use App\Models\Educational\Evaluation\EvaluationCriteria;
use Illuminate\Database\Seeder;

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
                    'name' => 'ទម្រង់វាយតម្លៃគ្រូបង្រៀនស្តង់ដារ (Standard Teacher Evaluation Form)',
                    'description' => 'ទម្រង់វាយតម្លៃស្តង់ដារសម្រាប់មហាវិទ្យាល័យ ផ្អែកលើស្តង់ដាក្រសួងអប់រំជាតិ',
                    'sort_order' => 1,
                    'is_active' => true,
                ],
                'criteria' => [
                    ['code' => '1', 'question' => 'គ្រូបង្រៀនគោរពពេលវេលាម៉ោងរៀនទៀងទាត់ ទាំងម៉ោងចូល និងម៉ោងចេញតាមកាលវិភាគ', 'sort_order' => 1],
                    ['code' => '2', 'question' => 'គ្រូបង្រៀនមានសម្លៀកបំពាក់សមរម្យ', 'sort_order' => 2],
                    ['code' => '3', 'question' => 'គ្រូបង្រៀនមានសីលធម៌និងសម្តីសមរម្យក្នុងការបង្រៀនដូចជា ការប្រើប្រាស់ភាសា និងកាយវិការសមរម្យ', 'sort_order' => 3],
                    ['code' => '4', 'question' => 'គ្រូបង្រៀនមានទំនាក់ទំនងល្អជាមួយនិស្សិត និងផ្តល់ការប្រឹក្សាយោបល់លើការសិក្សារបស់និស្សិត', 'sort_order' => 4],
                    ['code' => '5', 'question' => 'គ្រូបង្រៀនគ្រប់គ្រងថ្នាក់រៀននិងវត្តមានបានល្អ', 'sort_order' => 5],
                    ['code' => '6', 'question' => 'គ្រូបង្រៀនបានបង្ហាញគ្រោងមេរៀនលម្អិតនិងផ្តល់សៀវភៅគោល និងឯកសារគាំទ្រការបង្រៀន', 'sort_order' => 6],
                    ['code' => '7', 'question' => 'គ្រូបង្រៀន ពន្យល់ពីលទ្ធផលសិក្សារំពឹងទុកនៃមុខវិជ្ជា និងពន្យល់ពីលក្ខណៈវិនិច្ឆ័យវាយតម្លៃនិងវិធីសាស្ត្រវាយតម្លៃការសិក្សារបស់និស្សិត', 'sort_order' => 7],
                    ['code' => '8', 'question' => 'គ្រូបង្រៀនបានរំលឹកមេរៀនចាស់មុនចាប់ផ្តើមមេរៀនថ្មីតាមរយៈសំណួរផ្ទាល់មាត់ ឬ Quiz', 'sort_order' => 8],
                    ['code' => '9', 'question' => 'គ្រូបង្រៀនប្រើប្រាស់សកម្មភាពបង្រៀន និងអនុវត្តផ្សេងៗ ដូចជាការបង្កើតគំនិតឱ្យនិស្សិតសកម្ម បណ្តុះការធ្វើការងារក្រុម និងបញ្ចូលផ្នែកបំណិនជីវិត ដែលមានភាពបត់បែននិងច្នៃប្រឌិត', 'sort_order' => 9],
                    ['code' => '10', 'question' => 'គ្រូបង្រៀនប្រើប្រាស់សកម្មភាពបង្រៀន និងអនុវត្តផ្សេងៗដោយមានការជំរុញឱ្យប្រើប្រាស់បំណិនបច្ចេកវិទ្យាព័ត៌មាន (ICT)', 'sort_order' => 10],
                    ['code' => '11', 'question' => 'ការពន្យល់មេរៀនរបស់គ្រូបង្រៀនដោយលើកឧទាហរណ៍បទពិសោធន៍ការងារ និងសង្គមជាក់ស្តែង', 'sort_order' => 11],
                    ['code' => '12', 'question' => 'គ្រូបង្រៀនលើកទឹកចិត្ត និងជំរុញនិស្សិតឱ្យមានការគិតរិះគន់ និងឆ្លើយសំណួរ', 'sort_order' => 12],
                    ['code' => '13', 'question' => 'គ្រូបង្រៀនដឹកនាំនិស្សិតក្នុងកិច្ចការស្រាវជ្រាវ និងអភិវឌ្ឍគម្រោងស្រាវជ្រាវតូចៗដាក់ឱ្យនិស្សិត ដើម្បីឆ្លើយតបទៅនឹងផែនការបង្រៀន គោលបំណង និងខ្លឹមសារមេរៀន', 'sort_order' => 13],
                    ['code' => '14', 'question' => 'គ្រូបង្រៀនបានវាយតម្លៃការសិក្សារបស់និស្សិតមានតម្លាភាព និងត្រឹមត្រូវ ដូចជា ការប្រឡង ឬការឱ្យពិន្ទុលើការធ្វើបទបង្ហាញ ការធ្វើគម្រោងតូចៗ ការចុះទស្សនកិច្ចសិក្សា ការពិសោធន៍ និងការស្រាវជ្រាវ ជាដើម។', 'sort_order' => 14],
                    ['code' => '15', 'question' => 'គ្រូបង្រៀនផ្តល់យោបល់ត្រឡប់លើកិច្ចការនិស្សិតទាន់ពេលវេលា និងមានភាពច្បាស់លាស់ ព្រមទាំងជួយឱ្យនិស្សិតអភិវឌ្ឍចំណេះដឹងបន្ថែម។', 'sort_order' => 15],
                ],
            ],

            // ── Template 2: Management Evaluation Form ──
            [
                'category' => [
                    'name' => 'កម្រងសំណួរវាយតម្លៃគ្រូបង្រៀន (ដោយអង្គភាពបណ្តុះបណ្តាល)',
                    'description' => 'ទម្រង់វាយតម្លៃគ្រូបង្រៀនដោយថ្នាក់ដឹកនាំ ឬអង្គភាពបណ្តុះបណ្តាល',
                    'sort_order' => 2,
                    'is_active' => true,
                ],
                'criteria' => [
                    ['code' => 'M1', 'question' => 'ការរៀបចំខ្លួនរបស់គ្រូបង្រៀនមានរបៀបរៀបរយនិងសមរម្យទាំងសម្លៀកបំពាក់', 'sort_order' => 1],
                    ['code' => 'M2', 'question' => 'គ្រូបង្រៀនមានសីលធម៌និងសម្តីសមរម្យក្នុងការបង្រៀនដូចជា ការប្រើប្រាស់ភាសានិយាយ និងកាយវិការសមរម្យនៅក្នុងការបង្រៀន', 'sort_order' => 2],
                    ['code' => 'M3', 'question' => 'គ្រូបង្រៀនបានរំលឹកមេរៀនចាស់មុនចាប់ផ្តើមមេរៀនថ្មីតាមរយៈសំណួរផ្ទាល់មាត់ ឬ Quiz', 'sort_order' => 3],
                    ['code' => 'M4', 'question' => 'គ្រូបង្រៀនបានផ្តល់និងពន្យល់លើលទ្ធផលសិក្សារំពឹងទុកនៃមុខវិជ្ជាគ្រប់គ្រាន់ និងមានភាពច្បាស់លាស់', 'sort_order' => 4],
                    ['code' => 'M5', 'question' => 'គ្រូបង្រៀនយល់ច្បាស់ពីគោលបំណង និងខ្លឹមសារនៃមុខវិជ្ជា និងមេរៀនដែលត្រូវបង្រៀន', 'sort_order' => 5],
                    ['code' => 'M6', 'question' => 'គ្រូបង្រៀនប្រើប្រាស់វិធីសាស្ត្របង្រៀនផ្សេងៗដូចជាការបង្កើតគំនិត និស្សិតសកម្ម បណ្តុះការធ្វើការជាក្រុម និងបញ្ចូលផ្នែកបំណិន ដែលមានភាពបត់បែននិងច្នៃប្រឌិត', 'sort_order' => 6],
                    ['code' => 'M7', 'question' => 'គ្រូបង្រៀនប្រើប្រាស់ទម្រង់ Bloom Taxonomy ក្នុងសកម្មភាពបង្រៀននៅក្នុងថ្នាក់', 'sort_order' => 7],
                    ['code' => 'M8', 'question' => 'ការពន្យល់មេរៀនរបស់គ្រូបង្រៀនដោយលើកឧទាហរណ៍បទពិសោធន៍ការងារ និងសង្គមជាក់ស្តែង', 'sort_order' => 8],
                    ['code' => 'M9', 'question' => 'គ្រូបង្រៀនលើកទឹកចិត្ត និងជំរុញនិស្សិតឱ្យមានការគិតរិះគន់ និងឆ្លើយសំណួរ និងធ្វើការងារជាក្រុម', 'sort_order' => 9],
                    ['code' => 'M10', 'question' => 'គ្រូបង្រៀនប្រើប្រាស់ពេលវេលាក្នុងថ្នាក់យ៉ាងមានប្រសិទ្ធភាពទាំងការគោរពពេលវេលាម៉ោងចូល និងចេញពីបង្រៀន', 'sort_order' => 10],
                    ['code' => 'M11', 'question' => 'គ្រូបង្រៀនគ្រប់គ្រងថ្នាក់រៀនបានល្អដោយទាក់ទាញនិស្សិតចូលរួមក្នុងការពិភាក្សា និងស្តាប់យល់មេរៀន', 'sort_order' => 11],
                    ['code' => 'M12', 'question' => 'គ្រូបង្រៀនដឹកនាំនិស្សិតក្នុងកិច្ចការស្រាវជ្រាវ និងអភិវឌ្ឍគម្រោងស្រាវជ្រាវតូចៗដាក់ឱ្យនិស្សិត ដើម្បីឆ្លើយតបទៅនឹងផែនការបង្រៀន គោលបំណង និងខ្លឹមសារមេរៀនព្រមទាំងមានការពន្យល់ ច្បាស់លាស់ដល់និស្សិត', 'sort_order' => 12],
                    ['code' => 'M13', 'question' => 'យោបល់គ្រូទូន្មានលើកិច្ចការនិស្សិតត្រូវបានផ្តល់ជូនទាន់ពេលវេលា និងមានភាពច្បាស់លាស់និងត្រឹមត្រូវ មិនលម្អៀង', 'sort_order' => 13],
                    ['code' => 'M14', 'question' => 'គ្រូបង្រៀនបានវាយតម្លៃការសិក្សារបស់និស្សិតមានតម្លាភាព និងត្រឹមត្រូវ ដូចជា ការប្រឡង ឬការឱ្យពិន្ទុលើការធ្វើបទបង្ហាញ ការធ្វើគម្រោងតូចៗ ការចុះទស្សនកិច្ចសិក្សា ការពិសោធន៍ និងការស្រាវជ្រាវជាដើម', 'sort_order' => 14],
                    ['code' => 'M15', 'question' => 'គ្រូបង្រៀនមានទំនាក់ទំនងល្អជាមួយនិស្សិត និងផ្តល់ការប្រឹក្សាយោបល់លើការសិក្សារបស់និស្សិត', 'sort_order' => 15],
                    ['code' => 'M16', 'question' => 'គ្រូមានទំនាក់ទំនងល្អជាមួយសហការី និងគណៈគ្រប់គ្រង', 'sort_order' => 16],
                    ['code' => 'M17', 'question' => 'ផ្តល់សៀវភៅគោល ស្លាយ និងគ្រោងបង្រៀនលម្អិត មុនពេលចាប់ផ្តើម', 'sort_order' => 17],
                    ['code' => 'M18', 'question' => 'ផ្តល់វិញ្ញាសា និងលទ្ធផលពិនិត្យទាន់ពេលវេលា', 'sort_order' => 18],
                    ['code' => 'M19', 'question' => 'បំពេញកិច្ចសន្យាបានមុនពេលចាប់ផ្តើមចំពោះគ្រូជួលការ', 'sort_order' => 19],
                    ['code' => 'M20', 'question' => 'បំពេញទម្រង់ម៉ោងបង្រៀនរាល់បញ្ចប់ម៉ោងបង្រៀន', 'sort_order' => 20],
                ],
            ],
        ];

        // Create default criteria groups and build a mapping by code
        $groupsConfig = [
            'punctuality' => [
                'name' => 'ការគោរពពេលវេលា និងវិន័យ',
                'codes' => ['1', '5', 'M10', 'M11', 'M20', '1.1', '3.1'],
            ],
            'attire' => [
                'name' => 'សម្លៀកបំពាក់ និងសីលធម៌បង្រៀន',
                'codes' => ['2', '3', 'M1', 'M2'],
            ],
            'methodology' => [
                'name' => 'វិធីសាស្ត្របង្រៀន និងការប្រើប្រាស់បច្ចេកវិទ្យា',
                'codes' => ['8', '9', '10', '11', '12', 'M3', 'M6', 'M7', 'M8', 'M9', '2.1', '2.2'],
            ],
            'syllabus' => [
                'name' => 'គ្រោងមេរៀន និងឯកសារជំនួយស្មារតី',
                'codes' => ['6', '7', 'M4', 'M5', 'M17', '1.2'],
            ],
            'assessment' => [
                'name' => 'ការវាយតម្លៃ និងមតិត្រឡប់ដល់និស្សិត',
                'codes' => ['13', '14', '15', 'M12', 'M13', 'M14', 'M18'],
            ],
            'relations' => [
                'name' => 'ទំនាក់ទំនង និងការសហការ',
                'codes' => ['4', 'M15', 'M16', 'M19'],
            ],
        ];

        $groupMap = [];
        foreach ($groupsConfig as $gInfo) {
            $group = \App\Models\Educational\Evaluation\EvaluationCriteriaGroup::firstOrCreate(
                ['name' => $gInfo['name']]
            );
            foreach ($gInfo['codes'] as $code) {
                $groupMap[$code] = $group->id;
            }
        }

        foreach ($templates as $templateData) {
            // Create or update the category
            $category = EvaluationCategory::updateOrCreate(
                ['name' => $templateData['category']['name']],
                $templateData['category']
            );

            // Clear old criteria to prevent duplicates and orphaned items
            EvaluationCriteria::where('category_id', $category->id)->delete();

            // Create criteria linked to this category
            foreach ($templateData['criteria'] as $criterionData) {
                $groupId = $groupMap[$criterionData['code']] ?? null;
                EvaluationCriteria::updateOrCreate(
                    ['code' => $criterionData['code'], 'category_id' => $category->id],
                    [
                        'category_id' => $category->id,
                        'criteria_group_id' => $groupId,
                        'question' => $criterionData['question'],
                        'sort_order' => $criterionData['sort_order'],
                        'is_active' => true,
                    ]
                );
            }
        }

        $this->command->info('✅ Evaluation Criteria seeded successfully!');
        $this->command->info('   → Template 1: Standard (15 criteria)');
        $this->command->info('   → Template 2: Management Form (20 criteria)');
    }
}
