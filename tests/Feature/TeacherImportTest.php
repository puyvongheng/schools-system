<?php

namespace Tests\Feature;

use App\Imports\TeachersImport;
use App\Models\Educational\Structure\Department;
use App\Models\Educational\Structure\Faculty;
use App\Models\Educational\Teacher\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeacherImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create the permission needed for route testing
        Permission::firstOrCreate(['name' => 'academic.teachers.create']);

        // Seed default roles
        Role::firstOrCreate(['name' => 'Teacher']);
        Role::firstOrCreate(['name' => 'Evaluation']);
        Role::firstOrCreate(['name' => 'Admin']);
    }

    public function test_export_template_requires_auth_and_permission()
    {
        $response = $this->get(route('teachers.export.template'));
        $response->assertRedirect('/login');

        $userWithoutPermission = User::factory()->create();
        $response = $this->actingAs($userWithoutPermission)->get(route('teachers.export.template'));
        $response->assertStatus(403);

        $userWithPermission = User::factory()->create();
        $userWithPermission->givePermissionTo('academic.teachers.create');

        $response = $this->actingAs($userWithPermission)->get(route('teachers.export.template'));
        $response->assertOk();
        $response->assertHeader('content-disposition', 'attachment; filename=teacher_import_template.xlsx');
    }

    public function test_teacher_import_assigns_specified_role_and_faculty_id()
    {
        // Setup database records
        $faculty = Faculty::create(['name' => 'Faculty of Science']);
        $department = Department::create([
            'name' => 'Computer Science',
            'faculty_id' => $faculty->id,
        ]);

        // Mock import rows
        $rows = new Collection([
            [
                'code_optional' => 'TCH-TEST-1',
                'first_name_khmer' => 'សុក',
                'last_name_khmer' => 'សាន',
                'first_name_latin' => 'Sok',
                'last_name_latin' => 'San',
                'gender_malefemale' => 'male',
                'date_of_birth_yyyy_mm_dd' => '1985-10-25',
                'phone' => '012345678',
                'email' => 'soksan@example.com',
                'position_teacherprincipalhead_of_departmentvice_principal' => 'teacher',
                'department_name' => 'Computer Science',
                'role_optional' => 'Evaluation',
            ],
            [
                'code_optional' => 'TCH-TEST-2',
                'first_name_khmer' => 'ចាន់',
                'last_name_khmer' => 'ធី',
                'first_name_latin' => 'Chan',
                'last_name_latin' => 'Thy',
                'gender_malefemale' => 'female',
                'date_of_birth_yyyy_mm_dd' => '1990-05-12',
                'phone' => '098765432',
                'email' => 'chanthy@example.com',
                'position_teacherprincipalhead_of_departmentvice_principal' => 'head_of_department',
                'department_name' => 'Computer Science',
                'role_optional' => '', // Empty role should default to Teacher
            ],
        ]);

        $import = new TeachersImport;
        $import->collection($rows);

        $this->assertEquals(2, $import->getImportedCount());
        $this->assertEquals(0, $import->getSkippedCount());

        // Assert first teacher was created with user role 'Evaluation' and the department's faculty_id
        $user1 = User::where('email', 'soksan@example.com')->first();
        $this->assertNotNull($user1);
        $this->assertTrue($user1->hasRole('Evaluation'));
        $this->assertEquals($faculty->id, $user1->faculty_id);

        $teacher1 = Teacher::where('code', 'TCH-TEST-1')->first();
        $this->assertNotNull($teacher1);
        $this->assertEquals($department->id, $teacher1->departments_id);
        $this->assertEquals('teacher', $teacher1->position->value);

        // Assert second teacher was created with default user role 'Teacher' and correct faculty_id
        $user2 = User::where('email', 'chanthy@example.com')->first();
        $this->assertNotNull($user2);
        $this->assertTrue($user2->hasRole('Teacher'));
        $this->assertEquals($faculty->id, $user2->faculty_id);

        $teacher2 = Teacher::where('code', 'TCH-TEST-2')->first();
        $this->assertNotNull($teacher2);
        $this->assertEquals('head_of_department', $teacher2->position->value);
    }

    public function test_import_preview_requires_auth_and_permission()
    {
        $response = $this->post(route('teachers.import-preview'), []);
        $response->assertRedirect('/login');

        $userWithoutPermission = User::factory()->create();
        $response = $this->actingAs($userWithoutPermission)->post(route('teachers.import-preview'), []);
        $response->assertStatus(403);
    }

    public function test_import_check_endpoint()
    {
        $user = User::factory()->create();
        $user->givePermissionTo('academic.teachers.create');

        $faculty = Faculty::create(['name' => 'Faculty of Science']);
        $department = Department::create([
            'name' => 'Physics',
            'faculty_id' => $faculty->id,
        ]);

        $teachers = [
            [
                'code' => 'TCH-NEW-1',
                'first_name_khmer' => 'ចាន់',
                'last_name_khmer' => 'បុល',
                'first_name_latin' => 'Chan',
                'last_name_latin' => 'Bol',
                'gender' => 'male',
                'dob' => '1990-01-01',
                'phone' => '098765432',
                'email' => 'chanbol@example.com',
                'position' => 'teacher',
                'department_name' => 'Physics',
                'role' => 'Teacher',
            ],
        ];

        $response = $this->actingAs($user)->post(route('teachers.import-check'), [
            'teachers' => $teachers,
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.0.status_code', 'new');
        $response->assertJsonPath('data.0.departments_id', $department->id);
    }

    public function test_import_final_inserts_and_updates_data()
    {
        $user = User::factory()->create();
        $user->givePermissionTo('academic.teachers.create');

        $faculty = Faculty::create(['name' => 'Faculty of Science']);
        $department = Department::create([
            'name' => 'Mathematics',
            'faculty_id' => $faculty->id,
        ]);

        $teachers = [
            [
                'code' => 'TCH-FINAL-1',
                'first_name_khmer' => 'លី',
                'last_name_khmer' => 'ហេង',
                'first_name_latin' => 'Ly',
                'last_name_latin' => 'Heng',
                'gender' => 'male',
                'dob' => '1992-02-02',
                'phone' => '012345678',
                'email' => 'lyheng@example.com',
                'position' => 'vice_principal',
                'departments_id' => $department->id,
                'department_name' => 'Mathematics',
                'role' => 'Teacher',
            ],
        ];

        $response = $this->actingAs($user)->post(route('teachers.import-final'), [
            'teachers' => $teachers,
        ]);

        $response->assertOk();
        $response->assertJsonPath('imported_count', 1);

        $this->assertDatabaseHas('users', ['email' => 'lyheng@example.com']);
        $this->assertDatabaseHas('teachers', ['code' => 'TCH-FINAL-1', 'position' => 'vice_principal']);
    }
}
