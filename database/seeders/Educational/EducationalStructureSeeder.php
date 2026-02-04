<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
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
        $this->command->info('⏳ Seeding Educational Structure (Without School)...');


        

        $degreeAssociate = DegreeLevel::updateOrCreate(
            ['code' => 'AS'],
            ['name' => 'បរិញ្ញាបត្ររង', 'duration_years' => 2]
        );


        $degreeBachelor = DegreeLevel::updateOrCreate(
            ['code' => 'BA'],
            ['name' => 'បរិញ្ញាបត្រ', 'duration_years' => 4]
        );


        $this->command->info("🎓 Degree Levels Ready");

        /**
         * ---------------------------------------------------------
         * 5. Faculties & Departments
         * ---------------------------------------------------------
         */
        // ដក school_id ចេញពី Faculty ដែរ
        $facultyIT = Faculty::firstOrCreate(
            ['name' => 'មហាវិទ្យាល័យវិទ្យាសាស្ត្រកុំព្យូទ័រ']
        );

        $facultyBusiness = Faculty::firstOrCreate(
            ['name' => 'មហាវិទ្យាល័យគ្រប់គ្រងពាណិជ្ជកម្ម']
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
         * 6. Majors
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
         * 7. Major → Degree Level Linking
         * ---------------------------------------------------------
         */
        $mdl = MajorDegreeLevel::updateOrCreate(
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
         * 8. Major Pricing
         * ---------------------------------------------------------
         */
        MajorPricing::updateOrCreate(
            [
                'academic_year_id' => $academicYear->id,
                'major_degree_level_id' => $mdl->id,
            ],
            [
                'tuition_fee' => 750,
                'is_active' => true,
                'effective_date' => Carbon::now()->subMonth(),
                'expiry_date' => Carbon::now()->addYear(),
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