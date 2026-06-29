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
use App\Models\Educational\Teacher\Teacher;
use App\Models\Educational\Timetable\StudyShift;
use App\Models\User;
use App\Models\UserInformation\UserInformation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CurriculumImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create required permissions
        Permission::firstOrCreate(['name' => 'academic.curriculums.create']);
        Permission::firstOrCreate(['name' => 'academic.curriculums.view']);
    }

    public function test_guest_is_redirected_to_login()
    {
        $response = $this->post(route('educational.curriculums.import-preview'), []);
        $response->assertRedirect('/login');

        $response = $this->post(route('educational.curriculums.import-check'), []);
        $response->assertRedirect('/login');

        $response = $this->post(route('educational.curriculums.import-final'), []);
        $response->assertRedirect('/login');
    }

    public function test_unauthorized_user_is_forbidden()
    {
        $userWithoutPermission = User::factory()->create();

        $response = $this->actingAs($userWithoutPermission)->post(route('educational.curriculums.import-preview'), []);
        $response->assertStatus(403);

        $response = $this->actingAs($userWithoutPermission)->post(route('educational.curriculums.import-check'), []);
        $response->assertStatus(403);

        $response = $this->actingAs($userWithoutPermission)->post(route('educational.curriculums.import-final'), []);
        $response->assertStatus(403);
    }

    public function test_import_check_resolves_and_validates_curriculum_and_subjects()
    {
        $user = User::factory()->create();
        $user->givePermissionTo('academic.curriculums.create');

        // Create academic structure with proper departments
        $faculty = Faculty::create(['name' => 'Science & Technology']);
        $department = Department::create(['name' => 'Computer Science Dept', 'faculty_id' => $faculty->id]);
        
        $ay = AcademicYear::create(['name' => '2025-2026', 'generations' => '24']);
        $major = Major::create(['name' => 'Computer Science', 'department_id' => $department->id]);
        $degree = DegreeLevel::create(['name' => 'Bachelor']);
        $mdl = MajorDegreeLevel::create(['major_id' => $major->id, 'degree_level_id' => $degree->id]);
        $semester = Semester::create(['name' => 1, 'academic_year_id' => $ay->id]); // name is integer in DB
        $shift = StudyShift::create(['name' => 'Morning']);
        
        $subject = Subject::create([
            'name' => 'Software Engineering',
            'code' => 'CS-302',
            'faculty_id' => $faculty->id,
            'credit' => 3
        ]);

        $userInfo = UserInformation::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'gender' => 'male', // Must be lowercase 'male'
        ]);

        $teacher = Teacher::create([
            'code' => 'TCH-999',
            'departments_id' => $department->id,
            'user_information_id' => $userInfo->id,
        ]);

        $curriculums = [
            [
                'temp_id' => 'cur_temp_1',
                'name' => 'Class CS-Year3',
                'academic_year_name' => '2025-2026',
                'major_name' => 'Computer Science',
                'degree_level_name' => 'Bachelor',
                'semester_name' => '1', // numeric string — matches DB integer name=1
                'shift_name' => 'Morning',
                'generation_name' => '24',
                'max_students' => 45,
            ]
        ];

        $subjects = [
            [
                'class_name' => 'Class CS-Year3',
                'curriculum_temp_id' => 'cur_temp_1',
                'subject_code' => 'CS-302',
                'subject_name' => 'Software Engineering',
                'teacher_code' => 'TCH-999',
                'hours' => 45,
                'sessions' => 15,
            ]
        ];

        $response = $this->actingAs($user)->post(route('educational.curriculums.import-check'), [
            'curriculums' => $curriculums,
            'subjects' => $subjects
        ]);

        // Dump response to inspect returned data
        $response->dump();

        $response->assertOk();
        
        // Assert Curriculum resolved properties
        $response->assertJsonPath('data.curriculums.0.status_code', 'new');
        $response->assertJsonPath('data.curriculums.0.academic_year_id', $ay->id);
        $response->assertJsonPath('data.curriculums.0.major_degree_level_id', $mdl->id);
        $response->assertJsonPath('data.curriculums.0.semester_id', $semester->id);
        $response->assertJsonPath('data.curriculums.0.shift_id', $shift->id);

        // Assert Subjects resolved properties
        $response->assertJsonPath('data.subjects.0.status_code', 'new');
        $response->assertJsonPath('data.subjects.0.subject_id', $subject->id);
        $response->assertJsonPath('data.subjects.0.teacher_id', $teacher->id);
    }

    public function test_import_final_inserts_and_attaches_subjects()
    {
        $user = User::factory()->create();
        $user->givePermissionTo('academic.curriculums.create');

        $faculty = Faculty::create(['name' => 'Science & Technology']);
        $department = Department::create(['name' => 'Computer Science Dept', 'faculty_id' => $faculty->id]);

        $ay = AcademicYear::create(['name' => '2025-2026', 'generations' => '24']);
        $major = Major::create(['name' => 'Computer Science', 'department_id' => $department->id]);
        $degree = DegreeLevel::create(['name' => 'Bachelor']);
        $mdl = MajorDegreeLevel::create(['major_id' => $major->id, 'degree_level_id' => $degree->id]);
        $semester = Semester::create(['name' => 1, 'academic_year_id' => $ay->id]); // name is integer in DB
        $shift = StudyShift::create(['name' => 'Morning']);
        
        $subject = Subject::create([
            'name' => 'Software Engineering',
            'code' => 'CS-302',
            'faculty_id' => $faculty->id,
            'credit' => 3
        ]);

        $userInfo = UserInformation::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'gender' => 'male', // Must be lowercase 'male'
        ]);

        $teacher = Teacher::create([
            'code' => 'TCH-999',
            'departments_id' => $department->id,
            'user_information_id' => $userInfo->id,
        ]);

        $curriculums = [
            [
                'temp_id' => 'cur_temp_1',
                'name' => 'Class CS-Year3',
                'academic_year_id' => $ay->id,
                'major_degree_level_id' => $mdl->id,
                'semester_id' => $semester->id,
                'shift_id' => $shift->id,
                'generation_id' => $ay->id,
                'year_level' => 3,
                'max_students' => 45,
                'is_active' => true,
            ]
        ];

        $subjects = [
            [
                'curriculum_temp_id' => 'cur_temp_1',
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'credit' => 3,
                'hours' => 45,
                'sessions' => 15,
            ]
        ];

        $response = $this->actingAs($user)->post(route('educational.curriculums.import-final'), [
            'curriculums' => $curriculums,
            'subjects' => $subjects
        ]);

        $response->assertOk();
        $response->assertJsonPath('curriculums_created', 1);
        $response->assertJsonPath('subjects_attached', 1);

        // Verify database records
        $this->assertDatabaseHas('curriculums', [
            'name' => 'Class CS-Year3',
            'major_degree_level_id' => $mdl->id,
            'academic_year_id' => $ay->id,
            'semester_id' => $semester->id,
            'shift_id' => $shift->id,
            'year_level' => 3,
            'max_students' => 45,
        ]);

        $insertedCurriculum = Curriculum::where('name', 'Class CS-Year3')->first();
        $this->assertNotNull($insertedCurriculum);

        $this->assertDatabaseHas('curriculum_subjects', [
            'curriculum_id' => $insertedCurriculum->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'credit' => 3,
            'hours' => 45,
            'sessions' => 15,
        ]);
    }
}
