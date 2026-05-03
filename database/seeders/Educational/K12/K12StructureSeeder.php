<?php

namespace Database\Seeders\Educational\K12;

use Illuminate\Database\Seeder;
use App\Models\Educational\Structure\Faculty;
use App\Models\Educational\Structure\Department;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Structure\DegreeLevel;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Timetable\StudyShift;
use App\Models\Educational\TuitionFee;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Curriculum\CurriculumSubject;

class K12StructureSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $educationalStructure = [
            'មត្តេយ្យសិក្សា' => [
                'fees' => 350,
                'subjects' => [
                    'គំនូរ និងកាត់បិទ', 
                    'ចម្រៀង និងរបាំ', 
                    'ការប្រើប្រាស់ភាសា (ខ្មែរ)', 
                    'បំណិនជីវិត (អនាម័យ និងសីលធម៌)',
                    'ល្បែងអប់រំ/កីឡា'
                ],
                'grades' => [
                    'មត្តេយ្យកម្រិតទាប (អាយុ ៣ ឆ្នាំ)', 
                    'មត្តេយ្យកម្រិតមធ្យម (អាយុ ៤ ឆ្នាំ)', 
                    'មត្តេយ្យកម្រិតខ្ពស់ (អាយុ ៥ ឆ្នាំ)'
                ]
            ],
            'បឋមសិក្សា' => [
                'fees' => 500,
                'subjects' => ['ភាសាខ្មែរ', 'គណិតវិទ្យា', 'វិទ្យាសាស្ត្រ', 'សិក្សាសង្គម'],
                'grades' => ['ថ្នាក់ទី ១', 'ថ្នាក់ទី ២', 'ថ្នាក់ទី ៣', 'ថ្នាក់ទី ៤', 'ថ្នាក់ទី ៥', 'ថ្នាក់ទី ៦']
            ],
            'អនុវិទ្យាល័យ' => [
                'fees' => 700,
                'subjects' => ['ភាសាខ្មែរ', 'គណិតវិទ្យា', 'រូបវិទ្យា', 'គីមីវិទ្យា', 'ជីវវិទ្យា', 'ប្រវត្តិវិទ្យា', 'ភូមិវិទ្យា'],
                'grades' => ['ថ្នាក់ទី ៧', 'ថ្នាក់ទី ៨', 'ថ្នាក់ទី ៩']
            ],
            'វិទ្យាល័យ' => [
                'fees' => 900,
                'subjects' => ['គណិតវិទ្យា', 'រូបវិទ្យា', 'គីមីវិទ្យា', 'អក្សរសាស្ត្រខ្មែរ', 'ភាសាអង់គ្លេស'],
                'grades' => ['ថ្នាក់ទី ១០', 'ថ្នាក់ទី ១១', 'ថ្នាក់ទី ១២']
            ],
            'វគ្គសិក្សាខ្លីៗ (Short Courses)' => [
                'fees' => 50,
                'subjects' => [
                    'Computer Concepts & Windows',
                    'Microsoft Word Expert',
                    'Microsoft Excel for Admin',
                    'Advanced Microsoft PowerPoint',
                    'QuickBooks Accounting',
                    'Graphic Design (Photoshop & Illustrator)'
                ],
                'grades' => [
                    'Computer Administration (Level 1)',
                    'Computer Administration (Level 2)',
                    'Graphic Design Professional',
                    'Applied Accounting'
                ]
            ],
        ];

        // Create a generic faculty for K12 since K12 usually has one main "school" level.
        $faculty = Faculty::updateOrCreate(['name' => 'សាលាចំណេះទូទៅ']); // General Education School

        // Ensure an Academic Year exists to attach TuitionFees and Curriculums
        $academicYear = AcademicYear::firstOrCreate(
            ['name' => '2025-2026'], 
            ['generations' => 1, 'start_date' => now()->startOfYear(), 'end_date' => now()->addYear()->endOfYear(), 'status' => true]
        );

        // Ensure a Semester and Shift exist for the Curriculum
        $semester = Semester::firstOrCreate(
            ['name' => 1, 'academic_year_id' => $academicYear->id],
            ['start_date' => now()->startOfYear(), 'end_date' => now()->addMonths(6)->endOfMonth(), 'status' => true]
        );

        $shift = StudyShift::firstOrCreate(
            ['name' => 'ព្រឹក', 'is_weekend' => false]
        );

        foreach ($educationalStructure as $levelName => $data) {
            $grades = $data['grades'];
            $fees = $data['fees'];
            $subjects = $data['subjects'];

            // 1. Degree Level
            $degreeLevel = DegreeLevel::updateOrCreate(
                ['name' => $levelName],
                ['code' => 'K12-' . substr(md5($levelName), 0, 8), 'duration_years' => count($grades)]
            );

            // 2. Department
            $department = Department::updateOrCreate([
                'name' => $levelName,
                'faculty_id' => $faculty->id
            ]);

            // 3. Major (Grade)
            foreach ($grades as $index => $gradeName) {
                $major = Major::updateOrCreate([
                    'name' => $gradeName,
                    'department_id' => $department->id
                ], [
                    'code' => 'GR-' . substr(md5($gradeName), 0, 8)
                ]);

                // 4. Link Major and Degree Level with Tuition Fee
                $majorDegreeLevel = MajorDegreeLevel::updateOrCreate(
                    ['major_id' => $major->id, 'degree_level_id' => $degreeLevel->id],
                    ['tuition_fee' => $fees, 'duration_years' => 1, 'is_active' => true]
                );

                // 5. Create Curriculum
                $curriculum = Curriculum::updateOrCreate(
                    [
                        'major_degree_level_id' => $majorDegreeLevel->id,
                        'academic_year_id' => $academicYear->id,
                        'semester_id' => $semester->id,
                        'shift_id' => $shift->id,
                        'year_level' => 1,
                        'generation_id' => $academicYear->id,
                    ],
                    [
                        'name' => 'ថ្នាក់ ' . $gradeName . ' (' . $shift->name . ')',
                        'max_students' => 50,
                        'is_active' => true,
                    ]
                );

                // 6. Add Subjects for this Major (Grade)
                foreach ($subjects as $subIndex => $subjectName) {
                    $subjectCode = 'SUB-' . substr(md5($gradeName . $subjectName), 0, 6);
                    $subject = Subject::updateOrCreate(
                        ['code' => $subjectCode, 'major_id' => $major->id],
                        ['name' => $subjectName, 'credit' => 3]
                    );

                    // 7. Attach Subject to Curriculum (CurriculumSubject)
                    CurriculumSubject::updateOrCreate(
                        [
                            'curriculum_id' => $curriculum->id,
                            'subject_id' => $subject->id,
                        ],
                        [
                            'is_required' => true,
                            'order' => $subIndex + 1,
                            'credit' => 3,
                            'hours' => 45,
                            'sessions' => 15,
                        ]
                    );
                }

                // 8. Tuition Fee (Explicitly create for TuitionFee model)
                TuitionFee::updateOrCreate(
                    [
                        'major_degree_level_id' => $majorDegreeLevel->id,
                        'academic_year_id' => $academicYear->id,
                        'year_level' => 1
                    ],
                    [
                        'fee_amount' => $fees,
                        'description' => 'តម្លៃសិក្សាសម្រាប់ ' . $gradeName,
                        'is_active' => true
                    ]
                );
            }
        }
    }
}
