<?php

namespace Database\Seeders\Educational;

use Illuminate\Database\Seeder;
use App\Models\Educational\Score\ScoreType;
use App\Models\Educational\Score\ScoreGradeSetting;
use App\Models\Educational\Score\ScoreAcademicRule;
use App\Models\Educational\Score\Score;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Teacher\Teacher;
use App\Models\User;

class ScoreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Seed Score Types (ប្រភេទពិន្ទុ)
        $scoreTypes = [
            ['name' => 'វត្តមាន (Attendance)', 'max_score' => 10, 'min_score' => 0],
            ['name' => 'កិច្ចការផ្ទះ (Homework)', 'max_score' => 10, 'min_score' => 0],
            ['name' => 'តេស្តខ្លីៗ (Quiz)', 'max_score' => 10, 'min_score' => 0],
            ['name' => 'ប្រឡងពាក់កណ្តាលឆមាស (Midterm Exam)', 'max_score' => 30, 'min_score' => 0],
            ['name' => 'ប្រឡងបញ្ចប់ឆមាស (Final Exam)', 'max_score' => 40, 'min_score' => 0],
        ];

        foreach ($scoreTypes as $type) {
            ScoreType::updateOrCreate(['name' => $type['name']], $type);
        }

        // 2. Seed Academic Rules (ច្បាប់សិក្សា)
        ScoreAcademicRule::updateOrCreate(
            ['id' => 1],
            ['min_passing_score' => 50, 'max_absence_percent' => 25]
        );

        // 3. Seed Grade Settings (ការកំណត់និទ្ទេស)
        $activeAY = AcademicYear::where('status', true)->first();
        if (!$activeAY) {
            $activeAY = AcademicYear::first();
        }

        if ($activeAY) {
            $grades = [
                ['grade' => 'A', 'min_score' => 85, 'max_score' => 100, 'grade_point' => 4.0, 'is_passing' => true, 'description' => 'Excellent (ល្អប្រសើរ)'],
                ['grade' => 'B', 'min_score' => 75, 'max_score' => 84.99, 'grade_point' => 3.0, 'is_passing' => true, 'description' => 'Very Good (ល្អណាស់)'],
                ['grade' => 'C', 'min_score' => 65, 'max_score' => 74.99, 'grade_point' => 2.0, 'is_passing' => true, 'description' => 'Good (ល្អ)'],
                ['grade' => 'D', 'min_score' => 50, 'max_score' => 64.99, 'grade_point' => 1.0, 'is_passing' => true, 'description' => 'Fair (មធ្យម)'],
                ['grade' => 'E', 'min_score' => 45, 'max_score' => 49.99, 'grade_point' => 0.5, 'is_passing' => false, 'description' => 'Poor (ខ្សោយ)'],
                ['grade' => 'F', 'min_score' => 0, 'max_score' => 44.99, 'grade_point' => 0.0, 'is_passing' => false, 'description' => 'Failed (ធ្លាក់)'],
            ];

            foreach ($grades as $grade) {
                ScoreGradeSetting::updateOrCreate(
                    ['grade' => $grade['grade'], 'academic_year_id' => $activeAY->id],
                    $grade
                );
            }
        }

        // 4. Seed some Scores (if enrollments exist)
        $enrollments = StudentEnrollment::take(5)->get();
        $semesters = Semester::all();
        $subjects = Subject::take(3)->get();
        $teachers = Teacher::take(2)->get();
        $user = User::first();
        $types = ScoreType::all();

        if ($enrollments->isNotEmpty() && $semesters->isNotEmpty() && $subjects->isNotEmpty() && $types->isNotEmpty()) {
            foreach ($enrollments as $enrollment) {
                foreach ($subjects as $subject) {
                    foreach ($types as $type) {
                        Score::updateOrCreate(
                            [
                                'student_enrollment_id' => $enrollment->id,
                                'semester_id' => $semesters->first()->id,
                                'subject_id' => $subject->id,
                                'score_type_id' => $type->id,
                            ],
                            [
                                'score' => rand($type->min_score, $type->max_score),
                                'teacher_id' => $teachers->random()->id ?? null,
                                'created_by_id' => $user->id ?? null,
                                'is_retake' => false,
                                'retake_attempt' => 0,
                            ]
                        );
                    }
                }
            }
        }
    }
}
