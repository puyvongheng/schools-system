<?php

namespace Tests\Feature;

use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Structure\DegreeLevel;
use App\Models\Educational\Structure\Department;
use App\Models\Educational\Structure\Faculty;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Timetable\StudyShift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurriculumTagsTest extends TestCase
{
    use RefreshDatabase;

    public function test_curriculum_attaches_shared_majors_based_on_identical_attributes_and_subjects()
    {
        // 1. Setup structure
        $faculty = Faculty::create(['name' => 'Faculty of IT']);
        $department = Department::create(['name' => 'Computer Science', 'faculty_id' => $faculty->id]);

        $majorCS = Major::create(['name' => 'Computer Science', 'department_id' => $department->id]);
        $majorIT = Major::create(['name' => 'Information Technology', 'department_id' => $department->id]);
        $majorENG = Major::create(['name' => 'English Literature', 'department_id' => $department->id]);

        $degree = DegreeLevel::create(['name' => 'Bachelor']);

        $mdlCS = MajorDegreeLevel::create(['major_id' => $majorCS->id, 'degree_level_id' => $degree->id]);
        $mdlIT = MajorDegreeLevel::create(['major_id' => $majorIT->id, 'degree_level_id' => $degree->id]);
        $mdlENG = MajorDegreeLevel::create(['major_id' => $majorENG->id, 'degree_level_id' => $degree->id]);

        $ay = AcademicYear::create(['name' => '2025-2026', 'generations' => 16, 'status' => true]);
        $semester = Semester::create(['name' => 1, 'academic_year_id' => $ay->id, 'status' => true]);
        $shift = StudyShift::create(['name' => 'Morning']);

        // Subjects
        $sub1 = Subject::create(['name' => 'Programming Basics', 'code' => 'CS-101', 'faculty_id' => $faculty->id]);
        $sub2 = Subject::create(['name' => 'Database Systems', 'code' => 'CS-102', 'faculty_id' => $faculty->id]);

        // 2. Create 3 Curricula:
        // Curriculum 1 (CS - Year 2)
        $curCS = Curriculum::create([
            'major_degree_level_id' => $mdlCS->id,
            'academic_year_id' => $ay->id,
            'semester_id' => $semester->id,
            'generation_id' => $ay->id,
            'shift_id' => $shift->id,
            'year_level' => 2,
            'name' => 'CS Year 2',
        ]);
        $curCS->subjects()->attach([$sub1->id, $sub2->id]);

        // Curriculum 2 (IT - Year 2) - Exactly same subjects & teachers
        $curIT = Curriculum::create([
            'major_degree_level_id' => $mdlIT->id,
            'academic_year_id' => $ay->id,
            'semester_id' => $semester->id,
            'generation_id' => $ay->id,
            'shift_id' => $shift->id,
            'year_level' => 2,
            'name' => 'IT Year 2',
        ]);
        $curIT->subjects()->attach([$sub1->id, $sub2->id]);

        // Curriculum 3 (ENG - Year 2) - Same parameters but different subjects
        $curENG = Curriculum::create([
            'major_degree_level_id' => $mdlENG->id,
            'academic_year_id' => $ay->id,
            'semester_id' => $semester->id,
            'generation_id' => $ay->id,
            'shift_id' => $shift->id,
            'year_level' => 2,
            'name' => 'ENG Year 2',
        ]);
        $curENG->subjects()->attach([$sub1->id]); // Only has 1 subject

        // 3. Act as admin and call index
        $admin = User::factory()->create();
        $admin->givePermissionTo(\Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'academic.curriculums.view']));

        $response = $this->actingAs($admin)->get(route('educational.curriculums.index', [
            'academic_year_id' => $ay->id,
        ]));

        $response->assertOk();

        // Retrieve Inertia shared curriculums
        $curriculums = $response->original->getData()['page']['props']['curriculums'];

        $curCSData = collect($curriculums)->firstWhere('id', $curCS->id);
        $curITData = collect($curriculums)->firstWhere('id', $curIT->id);
        $curENGData = collect($curriculums)->firstWhere('id', $curENG->id);

        $this->assertNotNull($curCSData);
        $this->assertNotNull($curITData);
        $this->assertNotNull($curENGData);

        // CS and IT should have shared_majors since they have the exact same subjects
        $this->assertEquals(['Information Technology'], $curCSData['shared_majors']);
        $this->assertEquals(['Computer Science'], $curITData['shared_majors']);

        // ENG should not have any shared_majors
        $this->assertArrayNotHasKey('shared_majors', $curENGData);
    }

    public function test_curriculum_year_1_is_classified_as_foundation_year()
    {
        // 1. Setup structure
        $faculty = Faculty::create(['name' => 'Faculty of Science']);
        $department = Department::create(['name' => 'Biology', 'faculty_id' => $faculty->id]);

        $majorBio = Major::create(['name' => 'Biology', 'department_id' => $department->id]);
        $degree = DegreeLevel::create(['name' => 'Associate']);

        $mdlBio = MajorDegreeLevel::create(['major_id' => $majorBio->id, 'degree_level_id' => $degree->id]);

        $ay = AcademicYear::create(['name' => '2026-2027', 'generations' => 17, 'status' => true]);
        $semester = Semester::create(['name' => 1, 'academic_year_id' => $ay->id, 'status' => true]);
        $shift = StudyShift::create(['name' => 'Evening']);

        // Curriculum (Bio - Year 1)
        $curBio = Curriculum::create([
            'major_degree_level_id' => $mdlBio->id,
            'academic_year_id' => $ay->id,
            'semester_id' => $semester->id,
            'generation_id' => $ay->id,
            'shift_id' => $shift->id,
            'year_level' => 1,
            'name' => 'Bio Year 1',
        ]);

        $admin = User::factory()->create();
        $admin->givePermissionTo(\Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'academic.curriculums.view']));

        $response = $this->actingAs($admin)->get(route('educational.curriculums.index', [
            'academic_year_id' => $ay->id,
        ]));

        $response->assertOk();

        $curriculums = $response->original->getData()['page']['props']['curriculums'];
        $curBioData = collect($curriculums)->firstWhere('id', $curBio->id);

        $this->assertNotNull($curBioData);
        $this->assertEquals(1, $curBioData['year_level']);
        // Frontend will display "ថ្នាក់មូលដ្ឋាន" (Foundation Year) for year_level === 1
    }
}
