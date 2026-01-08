<?php

/**
 * ----------------------------------------------------------
 * HOW TO RUN THIS SEEDER
 * ----------------------------------------------------------
 * 1. Run ONLY this seeder:
 *      php artisan db:seed --class=EducationalStructureSeeder
 *
 * 2. Refresh all tables and seed:
 *      php artisan migrate:fresh --seed
 *
 * 3. Clear autoload if seeder not detected:
 *      composer dump-autoload
 * ----------------------------------------------------------
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Educational\School;
use App\Models\Educational\AcademicYear;
use App\Models\Educational\Semester;
use App\Models\Educational\Term;
use App\Models\Educational\Faculty;
use App\Models\Educational\Department;
use App\Models\Educational\Major;
use App\Models\Educational\DegreeLevel;
use App\Models\Educational\MajorDegreeLevel;
use App\Models\Educational\MajorPricing;
use Illuminate\Support\Carbon;

class EducationalStructureSeeder extends Seeder
{
    public function run()
    {
        $this->command->info('⏳ Seeding Educational Structure...');


        /**
         * ---------------------------------------------------------
         * 1. USE EXISTING SCHOOL (ID = 1)
         * ---------------------------------------------------------
         */
        $school = School::find(1);

        if (!$school) {
            $this->command->error("❌ School ID=1 not found. Please create school first.");
            return;
        }

        $this->command->info("🏫 Using School: {$school->name} (ID {$school->id})");


        /**
         * ---------------------------------------------------------
         * 2. Academic Year
         * ---------------------------------------------------------
         */
        $academicYear = AcademicYear::Create(
            [
                'name' => 'ឆ្នាំសិក្សា ២០២៤-២០២៥',
                'school_id' => $school->id
            ],
            [
                'start_date' => '2024-10-01',
                'end_date'   => '2025-09-30',
                // 'is_active'  => true,               // ❌ REMOVE
                'generations' => 10,               // ❌ REMOVE
                'education_level_id' => 1,         // ❌ REMOVE
            ]
        );

        // php artisan db:seed --class=EducationalStructureSeeder

        $this->command->info("📘 Academic Year Ready");


        /**
         * ---------------------------------------------------------
         * 3. Semesters
         * ---------------------------------------------------------
         */
        $semester1 = Semester::firstOrCreate(
            [
                'name' => 'ឆមាសទី១',
                'academic_year_id' => $academicYear->id
            ],
            [
                'start_date' => '2024-10-01',
                'end_date'   => '2025-02-28',
            ]
        );

        $semester2 = Semester::firstOrCreate(
            [
                'name' => 'ឆមាសទី២',
                'academic_year_id' => $academicYear->id
            ],
            [
                'start_date' => '2025-03-01',
                'end_date'   => '2025-07-31',
            ]
        );

        $this->command->info("📚 Semesters Ready");


        /**
         * ---------------------------------------------------------
         * 4. Terms
         * ---------------------------------------------------------
         */
        Term::firstOrCreate(['name' => 'វគ្គមូលដ្ឋាន', 'semester_id' => $semester1->id]);
        Term::firstOrCreate(['name' => 'វគ្គពង្រឹង', 'semester_id' => $semester1->id]);

        $this->command->info("🗂 Terms Ready");


        /**
         * ---------------------------------------------------------
         * 5. Degree Levels
         * ---------------------------------------------------------
         */
        $degreeAssociate = DegreeLevel::firstOrCreate(
            ['code' => 'AS'],
            [
                'name' => 'បរិញ្ញាបត្ររង',
                'duration_years' => 2
            ]
        );

        $degreeBachelor = DegreeLevel::firstOrCreate(
            ['code' => 'BA'],
            [
                'name' => 'បរិញ្ញាបត្រ',
                'duration_years' => 4
            ]
        );

        $this->command->info("🎓 Degree Levels Ready");


        /**
         * ---------------------------------------------------------
         * 6. Faculties & Departments
         * ---------------------------------------------------------
         */
        $facultyIT = Faculty::firstOrCreate(
            ['name' => 'មហាវិទ្យាល័យវិទ្យាសាស្ត្រកុំព្យូទ័រ', 'school_id' => $school->id]
        );

        $facultyBusiness = Faculty::firstOrCreate(
            ['name' => 'មហាវិទ្យាល័យគ្រប់គ្រងពាណិជ្ជកម្ម', 'school_id' => $school->id]
        );

        $deptSoftware = Department::firstOrCreate(
            ['name' => 'ផ្នែកអភិវឌ្ឍន៍កម្មវិធី', 'faculty_id' => $facultyIT->id]
        );

        $deptDesign = Department::firstOrCreate(
            ['name' => 'ផ្នែករចនាក្រាហ្វិក', 'faculty_id' => $facultyIT->id]
        );

        $deptMarketing = Department::firstOrCreate(
            ['name' => 'ផ្នែកទីផ្សារ', 'faculty_id' => $facultyBusiness->id]
        );

        $this->command->info("🏛 Faculties & Departments Ready");


        /**
         * ---------------------------------------------------------
         * 7. Majors
         * ---------------------------------------------------------
         */
        $majorCS = Major::firstOrCreate(
            ['code' => 'CS'],
            [
                'name' => 'វិទ្យាសាស្ត្រកុំព្យូទ័រ',
                'department_id' => $deptSoftware->id
            ]
        );

        $majorMarketing = Major::firstOrCreate(
            ['code' => 'MKT'],
            [
                'name' => 'ទីផ្សារឌីជីថល',
                'department_id' => $deptMarketing->id
            ]
        );

        $this->command->info("💼 Majors Ready");


        /**
         * ---------------------------------------------------------
         * 8. Major → Degree Level Linking
         * ---------------------------------------------------------
         */
        $mdl = MajorDegreeLevel::firstOrCreate(
            [
                'major_id' => $majorCS->id,
                'degree_level_id' => $degreeBachelor->id
            ],
            [
                'tuition_fee' => 1500,
                'duration_years' => 4,
                'is_active' => true,
            ]
        );

        $this->command->info("🔗 Major–DegreeLevel Linked");


        /**
         * ---------------------------------------------------------
         * 9. Major Pricing
         * ---------------------------------------------------------
         */
        MajorPricing::firstOrCreate(
            [
                'academic_year_id' => $academicYear->id,
                'major_degree_level_id' => $mdl->id,
            ],
            [
                'tuition_fee' => 750,
             
                'is_active' => true,
                'effective_date' => now()->subMonth(),
                'expiry_date' => now()->addYear(),
                'max_students' => 50,
            ]
        );

        $this->command->info("💵 Major Pricing Ready");


        /**
         * ---------------------------------------------------------
         * DONE
         * ---------------------------------------------------------
         */
        $this->command->info("🎉 DONE: Educational Structure Seeded Successfully!");
    }
}
