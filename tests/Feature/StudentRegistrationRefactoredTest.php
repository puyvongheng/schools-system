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
use App\Models\Educational\Student\Student;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Timetable\StudyShift;
use App\Models\User;
use App\Models\UserInformation\UserInformation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentRegistrationRefactoredTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;
    protected $academicYear;
    protected $semester;
    protected $shift;
    protected $majorDegreeLevel;
    protected $curriculum;

    protected function setUp(): void
    {
        parent::setUp();

        // Permissions and roles
        Permission::firstOrCreate(['name' => 'academic.registrations.view']);
        Permission::firstOrCreate(['name' => 'academic.registrations.create']);
        Permission::firstOrCreate(['name' => 'academic.registrations.edit']);
        Permission::firstOrCreate(['name' => 'academic.registrations.delete']);
        Permission::firstOrCreate(['name' => 'academic.students.edit']);
        Permission::firstOrCreate(['name' => 'academic.students.delete']);
        
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $adminRole->givePermissionTo([
            'academic.registrations.view',
            'academic.registrations.create',
            'academic.registrations.edit',
            'academic.registrations.delete',
            'academic.students.edit',
            'academic.students.delete',
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');

        // Setup academic structure
        $this->academicYear = AcademicYear::create([
            'name' => '2025-2026',
            'generations' => 25,
        ]);

        $this->semester = Semester::create([
            'academic_year_id' => $this->academicYear->id,
            'name' => '1',
        ]);

        $this->shift = StudyShift::create([
            'name' => 'Morning',
        ]);

        $faculty = Faculty::create(['name' => 'Faculty of Engineering']);
        $department = Department::create([
            'name' => 'Information Technology',
            'faculty_id' => $faculty->id,
        ]);
        $major = Major::create([
            'name' => 'Software Engineering',
            'department_id' => $department->id,
        ]);
        $degreeLevel = DegreeLevel::create(['name' => 'Bachelor']);
        $this->majorDegreeLevel = MajorDegreeLevel::create([
            'major_id' => $major->id,
            'degree_level_id' => $degreeLevel->id,
        ]);

        $this->curriculum = Curriculum::create([
            'major_degree_level_id' => $this->majorDegreeLevel->id,
            'academic_year_id' => $this->academicYear->id,
            'semester_id' => $this->semester->id,
            'generation_id' => $this->academicYear->id,
            'shift_id' => $this->shift->id,
            'year_level' => 1,
            'name' => 'Year 1 Semester 1',
            'is_active' => true,
            'max_students' => 50,
        ]);
    }

    public function test_student_financial_registration_creates_enrollment_directly()
    {
        // 1. Create a student record
        $userInfo = UserInformation::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'latin_first_name' => 'John',
            'latin_last_name' => 'Doe',
            'gender' => 'male',
        ]);
        $student = Student::create([
            'code' => 'STU-123',
            'user_information_id' => $userInfo->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);

        // 2. Call the student registration endpoint (previously financial registration)
        $payload = [
            'student_id' => $student->id,
            'academic_year_id' => $this->academicYear->id,
            'major_degree_level_id' => $this->majorDegreeLevel->id,
            'year_level' => 1,
        ];

        $response = $this->actingAs($this->admin)
            ->postJson('/educational/student-registration', $payload);

        $response->assertOk();
        $response->assertJsonPath('success', true);

        // 3. Assert enrollment was created directly
        $enrollment = StudentEnrollment::where('student_id', $student->id)
            ->where('curriculum_id', $this->curriculum->id)
            ->first();

        $this->assertNotNull($enrollment);
        $this->assertEquals('registered', $enrollment->status->value);
    }

    public function test_get_registrations_json_returns_virtual_registrations()
    {
        // 1. Create a student with direct enrollment
        $userInfo = UserInformation::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'gender' => 'male',
        ]);
        $student = Student::create([
            'code' => 'STU-123',
            'user_information_id' => $userInfo->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);

        $enrollment = StudentEnrollment::create([
            'student_id' => $student->id,
            'curriculum_id' => $this->curriculum->id,
            'academic_year_id' => $this->academicYear->id,
            'semester_id' => $this->semester->id,
            'status' => 'active',
        ]);

        // 2. Call the API to fetch registrations
        $response = $this->actingAs($this->admin)
            ->getJson('/educational/api/registrations?student_id=' . $student->id);

        $response->assertOk();
        $data = $response->json('data');

        // 3. Verify it grouped the enrollments into virtual registrations
        $this->assertCount(1, $data);
        $virtualReg = $data[0];
        $this->assertEquals($enrollment->id, $virtualReg['id']);
        $this->assertEquals($student->id, $virtualReg['student_id']);
        $this->assertCount(1, $virtualReg['enrollments']);
        $this->assertEquals($enrollment->id, $virtualReg['enrollments'][0]['id']);
    }

    public function test_enroll_student_using_virtual_registration()
    {
        // 1. Create a student and their initial enrollment
        $userInfo = UserInformation::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'gender' => 'male',
        ]);
        $student = Student::create([
            'code' => 'STU-123',
            'user_information_id' => $userInfo->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);

        $initialEnrollment = StudentEnrollment::create([
            'student_id' => $student->id,
            'curriculum_id' => $this->curriculum->id,
            'academic_year_id' => $this->academicYear->id,
            'semester_id' => $this->semester->id,
            'status' => 'active',
        ]);

        // 2. Create another curriculum for Semester 2
        $semester2 = Semester::create([
            'academic_year_id' => $this->academicYear->id,
            'name' => '2',
        ]);

        $curriculum2 = Curriculum::create([
            'major_degree_level_id' => $this->majorDegreeLevel->id,
            'academic_year_id' => $this->academicYear->id,
            'semester_id' => $semester2->id,
            'generation_id' => $this->academicYear->id,
            'shift_id' => $this->shift->id,
            'year_level' => 1,
            'name' => 'Year 1 Semester 2',
            'is_active' => true,
            'max_students' => 50,
        ]);

        // 3. Call enrollStudent using initialEnrollment ID as registration_id
        $payload = [
            'registration_id' => $initialEnrollment->id,
            'curriculum_id' => $curriculum2->id,
        ];

        $response = $this->actingAs($this->admin)
            ->postJson('/educational/api/enroll-student', $payload);

        $response->assertOk();

        // 4. Assert new enrollment was created
        $newEnrollment = StudentEnrollment::where('student_id', $student->id)
            ->where('curriculum_id', $curriculum2->id)
            ->first();

        $this->assertNotNull($newEnrollment);
        $this->assertEquals('active', $newEnrollment->status->value);
    }

    public function test_batch_enrollment_eligible_students_and_store()
    {
        // 1. Create a student with initial enrollment (making them in the major)
        $userInfo = UserInformation::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'gender' => 'male',
        ]);
        $student = Student::create([
            'code' => 'STU-123',
            'user_information_id' => $userInfo->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);

        StudentEnrollment::create([
            'student_id' => $student->id,
            'curriculum_id' => $this->curriculum->id,
            'academic_year_id' => $this->academicYear->id,
            'semester_id' => $this->semester->id,
            'status' => 'active',
        ]);

        // 2. Create target curriculum for Semester 2
        $semester2 = Semester::create([
            'academic_year_id' => $this->academicYear->id,
            'name' => '2',
        ]);

        $curriculum2 = Curriculum::create([
            'major_degree_level_id' => $this->majorDegreeLevel->id,
            'academic_year_id' => $this->academicYear->id,
            'semester_id' => $semester2->id,
            'generation_id' => $this->academicYear->id,
            'shift_id' => $this->shift->id,
            'year_level' => 1,
            'name' => 'Year 1 Semester 2',
            'is_active' => true,
            'max_students' => 50,
        ]);

        // 3. Fetch eligible students for curriculum 2
        $response = $this->actingAs($this->admin)
            ->getJson('/educational/batch-enrollment/eligible/' . $curriculum2->id);

        $response->assertOk();
        $eligible = $response->json('data');

        $this->assertCount(1, $eligible);
        $this->assertEquals($student->id, $eligible[0]['student_id']);

        // 4. Enroll the student in target curriculum
        $storePayload = [
            'curriculum_id' => $curriculum2->id,
            'student_ids' => [$student->id],
        ];

        $storeResponse = $this->actingAs($this->admin)
            ->postJson('/educational/batch-enrollment/store', $storePayload);

        $storeResponse->assertOk();

        // 5. Assert enrollment was created
        $exists = StudentEnrollment::where('student_id', $student->id)
            ->where('curriculum_id', $curriculum2->id)
            ->exists();

        $this->assertTrue($exists);
    }

    public function test_update_enrollment_status()
    {
        $userInfo = UserInformation::create([
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'gender' => 'female',
        ]);
        $student = Student::create([
            'code' => 'STU-456',
            'user_information_id' => $userInfo->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);

        $enrollment = StudentEnrollment::create([
            'student_id' => $student->id,
            'curriculum_id' => $this->curriculum->id,
            'academic_year_id' => $this->academicYear->id,
            'semester_id' => $this->semester->id,
            'status' => 'active',
        ]);

        // Try updating status without required permission (acting as a guest or basic user)
        $unauthorizedUser = User::factory()->create();
        $response = $this->actingAs($unauthorizedUser)
            ->putJson("/student-enrollments/{$enrollment->id}/status", ['status' => 'dropped']);
        $response->assertStatus(403);

        // Update status with correct permission
        $response = $this->actingAs($this->admin)
            ->putJson("/student-enrollments/{$enrollment->id}/status", ['status' => 'dropped']);
        
        $response->assertOk();
        $response->assertJsonPath('success', true);
        
        $enrollment->refresh();
        $this->assertEquals('dropped', $enrollment->status->value);
    }

    public function test_update_enrollment_remarks()
    {
        $userInfo = UserInformation::create([
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'gender' => 'female',
        ]);
        $student = Student::create([
            'code' => 'STU-789',
            'user_information_id' => $userInfo->id,
            'academic_year_id' => $this->academicYear->id,
            'status' => 'active',
        ]);

        $enrollment = StudentEnrollment::create([
            'student_id' => $student->id,
            'curriculum_id' => $this->curriculum->id,
            'academic_year_id' => $this->academicYear->id,
            'semester_id' => $this->semester->id,
            'status' => 'active',
            'remarks' => 'Initial remark',
        ]);

        // Try updating remarks with correct permission
        $response = $this->actingAs($this->admin)
            ->putJson("/student-enrollments/{$enrollment->id}/remarks", ['remarks' => 'Updated remark']);
        
        $response->assertOk();
        $response->assertJsonPath('success', true);
        
        $enrollment->refresh();
        $this->assertEquals('Updated remark', $enrollment->remarks);
    }
}

