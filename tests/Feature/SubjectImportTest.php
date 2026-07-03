<?php

namespace Tests\Feature;

use App\Imports\SubjectsImport;
use App\Models\Educational\Structure\Faculty;
use App\Models\Educational\Structure\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SubjectImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create the permission needed for route testing
        Permission::firstOrCreate(['name' => 'academic.subjects.create']);
        Permission::firstOrCreate(['name' => 'academic.subjects.view']);
    }

    public function test_export_template_requires_auth_and_permission()
    {
        $response = $this->get(route('subjects.export.template'));
        $response->assertRedirect('/login');

        $userWithoutPermission = User::factory()->create();
        $response = $this->actingAs($userWithoutPermission)->get(route('subjects.export.template'));
        $response->assertStatus(403);

        $userWithPermission = User::factory()->create();
        $userWithPermission->givePermissionTo('academic.subjects.create');

        $response = $this->actingAs($userWithPermission)->get(route('subjects.export.template'));
        $response->assertOk();
        $response->assertHeader('content-disposition', 'attachment; filename=subject_import_template.xlsx');
    }

    public function test_subject_import_resolves_faculty_and_creates_records()
    {
        // Setup database records
        $faculty1 = Faculty::create(['name' => 'Faculty of Science']);
        $faculty2 = Faculty::create(['name' => 'Faculty of Engineering']);

        // Mock import rows
        $rows = new Collection([
            [
                'subject_name' => 'General Physics I',
                'code_optional' => 'PHY-101',
                'faculty_name' => 'Faculty of Science',
                'credit_optional' => '4',
            ],
            [
                'subject_name' => 'Calculus I',
                'code_optional' => 'MTH-101',
                'faculty_name' => 'Faculty of Science',
                'credit_optional' => '', // Default credit is 3
            ],
            [
                'subject_name' => 'Programming Basics',
                'code_optional' => 'CS-101',
                'faculty_name' => 'Faculty of Engineering',
                'credit_optional' => '3',
            ],
        ]);

        $import = new SubjectsImport;
        $import->collection($rows);

        $this->assertEquals(3, $import->getImportedCount());
        $this->assertEquals(0, $import->getSkippedCount());

        // Assert General Physics I is created under Faculty of Science with 4 credits
        $phys = Subject::where('name', 'General Physics I')->first();
        $this->assertNotNull($phys);
        $this->assertEquals('PHY-101', $phys->code);
        $this->assertEquals($faculty1->id, $phys->faculty_id);
        $this->assertEquals(4, $phys->credit);

        // Assert Calculus I is created under Faculty of Science with default 3 credits
        $calc = Subject::where('name', 'Calculus I')->first();
        $this->assertNotNull($calc);
        $this->assertEquals('MTH-101', $calc->code);
        $this->assertEquals($faculty1->id, $calc->faculty_id);
        $this->assertEquals(3, $calc->credit);

        // Assert Programming Basics is created under Faculty of Engineering
        $prog = Subject::where('name', 'Programming Basics')->first();
        $this->assertNotNull($prog);
        $this->assertEquals('CS-101', $prog->code);
        $this->assertEquals($faculty2->id, $prog->faculty_id);
        $this->assertEquals(3, $prog->credit);
    }

    public function test_subject_import_prevents_duplicates_within_same_faculty()
    {
        $faculty = Faculty::create(['name' => 'Faculty of Science']);

        // Create an existing subject
        Subject::create([
            'name' => 'Calculus I',
            'code' => 'MTH-101',
            'faculty_id' => $faculty->id,
            'credit' => 3,
        ]);

        $rows = new Collection([
            [
                'subject_name' => 'Calculus I', // Duplicate name in same faculty
                'code_optional' => 'MTH-102',
                'faculty_name' => 'Faculty of Science',
            ],
            [
                'subject_name' => 'Calculus II',
                'code_optional' => 'MTH-101', // Duplicate code in same faculty
                'faculty_name' => 'Faculty of Science',
            ],
            [
                'subject_name' => 'Calculus II',
                'code_optional' => 'MTH-102', // Valid new subject
                'faculty_name' => 'Faculty of Science',
            ],
        ]);

        $import = new SubjectsImport;
        $import->collection($rows);

        $this->assertEquals(1, $import->getImportedCount());
        $this->assertEquals(2, $import->getSkippedCount());

        $this->assertTrue(Subject::where('name', 'Calculus II')->exists());
    }

    public function test_subject_import_scopes_faculty_to_logged_in_user_under_multitenancy()
    {
        $facultyScience = Faculty::create(['name' => 'Faculty of Science']);
        $facultyEngineering = Faculty::create(['name' => 'Faculty of Engineering']);

        // Logged-in admin has faculty_id restricted to Faculty of Engineering
        $admin = User::factory()->create(['faculty_id' => $facultyEngineering->id]);
        $admin->givePermissionTo('academic.subjects.create');
        $this->actingAs($admin);

        // Attempting to import to Faculty of Science should be forced to Faculty of Engineering
        $rows = new Collection([
            [
                'subject_name' => 'Forced Engineering Subject',
                'code_optional' => 'ENG-999',
                'faculty_name' => 'Faculty of Science', // Will be ignored because admin is restricted
            ],
        ]);

        $import = new SubjectsImport;
        $import->collection($rows);

        $this->assertEquals(1, $import->getImportedCount());

        $subj = Subject::where('name', 'Forced Engineering Subject')->first();
        $this->assertNotNull($subj);
        // Scoped to admin's faculty instead of the sheet's value
        $this->assertEquals($facultyEngineering->id, $subj->faculty_id);
    }

    public function test_import_preview_requires_auth_and_permission()
    {
        $response = $this->post(route('subjects.import-preview'), []);
        $response->assertRedirect('/login');

        $userWithoutPermission = User::factory()->create();
        $response = $this->actingAs($userWithoutPermission)->post(route('subjects.import-preview'), []);
        $response->assertStatus(403);
    }

    public function test_import_check_endpoint()
    {
        $user = User::factory()->create();
        $user->givePermissionTo('academic.subjects.create');

        $faculty = Faculty::create(['name' => 'Faculty of Science']);

        $subjects = [
            [
                'code' => 'MTH-201',
                'name' => 'Linear Algebra',
                'faculty_name' => 'Faculty of Science',
                'credit' => 3,
            ],
        ];

        $response = $this->actingAs($user)->post(route('subjects.import-check'), [
            'subjects' => $subjects,
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.0.status_code', 'new');
        $response->assertJsonPath('data.0.faculty_id', $faculty->id);
    }

    public function test_import_final_inserts_and_updates_data()
    {
        $user = User::factory()->create();
        $user->givePermissionTo('academic.subjects.create');

        $faculty = Faculty::create(['name' => 'Faculty of Science']);

        $subjects = [
            [
                'code' => 'MTH-202',
                'name' => 'Abstract Algebra',
                'faculty_id' => $faculty->id,
                'faculty_name' => 'Faculty of Science',
                'credit' => 4,
            ],
        ];

        $response = $this->actingAs($user)->post(route('subjects.import-final'), [
            'subjects' => $subjects,
        ]);

        $response->assertOk();
        $response->assertJsonPath('imported_count', 1);

        $this->assertDatabaseHas('subjects', [
            'code' => 'MTH-202',
            'name' => 'Abstract Algebra',
            'faculty_id' => $faculty->id,
            'credit' => 4,
        ]);
    }
}
