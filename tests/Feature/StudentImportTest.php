<?php

namespace Tests\Feature;

use App\Imports\StudentsImport;
use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Structure\DegreeLevel;
use App\Models\Educational\Structure\Department;
use App\Models\Educational\Structure\Faculty;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create the permission needed for route testing
        Permission::firstOrCreate(['name' => 'academic.students.view']);
        Permission::firstOrCreate(['name' => 'academic.students.create']);
        Permission::firstOrCreate(['name' => 'academic.students.edit']);

        // Seed default roles
        Role::firstOrCreate(['name' => 'Student']);
        Role::firstOrCreate(['name' => 'Admin']);
    }

    public function test_student_import_creates_new_students_and_updates_existing_ones()
    {
        // 1. Setup Academic Year, Faculty, Department, Major
        $academicYear = AcademicYear::create([
            'name' => '2025-2026',
            'generations' => 25,
        ]);

        // Seed Semester and StudyShift so curriculum can be created successfully
        \App\Models\Educational\Calendar\Semester::create([
            'academic_year_id' => $academicYear->id,
            'name' => 1,
        ]);

        \App\Models\Educational\Timetable\StudyShift::create([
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
        $majorDegreeLevel = MajorDegreeLevel::create([
            'major_id' => $major->id,
            'degree_level_id' => $degreeLevel->id,
        ]);

        // Row 1: New Student
        // Row 2: Existing Student (we will create them first, then import row 2 to update them)
        $existingUser = User::create([
            'name' => 'Old Name',
            'email' => 'existing@example.com',
            'password' => bcrypt('password'),
        ]);
        $existingUserInfo = \App\Models\UserInformation\UserInformation::create([
            'first_name' => 'ចាស់',
            'last_name' => 'ឈ្មោះ',
            'latin_first_name' => 'Old',
            'latin_last_name' => 'Name',
            'gender' => 'male',
            'phone' => '000000000',
            'user_id' => $existingUser->id,
        ]);
        $existingStudent = Student::create([
            'code' => 'STU-EXIST',
            'user_information_id' => $existingUserInfo->id,
            'academic_year_id' => $academicYear->id,
        ]);

        $rows = new Collection([
            [
                'code_optional' => 'STU-NEW',
                'first_name_khmer' => 'សាន',
                'last_name_khmer' => 'សុក',
                'first_name_latin' => 'San',
                'last_name_latin' => 'Sok',
                'gender_malefemale' => 'male',
                'date_of_birth_yyyy_mm_dd' => '2002-05-20',
                'phone' => '012345678',
                'email' => 'new@example.com',
                'major_name' => 'Software Engineering',
                'degree_level' => 'Bachelor',
                'academic_year_name' => '2025-2026',
                'semester' => '1',
                'generation' => '25',
                'shift' => 'Morning',
                'year_level_1_5' => '1',
            ],
            [
                'code_optional' => 'STU-EXIST',
                'first_name_khmer' => 'ថ្មី',
                'last_name_khmer' => 'ឈ្មោះ',
                'first_name_latin' => 'New',
                'last_name_latin' => 'Name',
                'gender_malefemale' => 'female',
                'date_of_birth_yyyy_mm_dd' => '2001-08-10',
                'phone' => '098765432',
                'email' => 'existing@example.com',
                'major_name' => 'Software Engineering',
                'degree_level' => 'Bachelor',
                'academic_year_name' => '2025-2026',
                'semester' => '1',
                'generation' => '25',
                'shift' => 'Morning',
                'year_level_1_5' => '2',
            ],
        ]);

        $import = new StudentsImport;
        $import->collection($rows);

        $this->assertEquals(2, $import->getImportedCount());
        $this->assertEquals(0, $import->getSkippedCount());

        // Verify STU-NEW was created
        $newStudent = Student::where('code', 'STU-NEW')->first();
        $this->assertNotNull($newStudent);
        $this->assertEquals('San', $newStudent->userInformation->latin_first_name);
        $this->assertEquals('new@example.com', $newStudent->userInformation->user->email);

        // Verify STU-NEW enrollment was created
        $newEnrollment = StudentEnrollment::where('student_id', $newStudent->id)->first();
        $this->assertNotNull($newEnrollment);
        $this->assertEquals(1, $newEnrollment->curriculum->year_level);
        $this->assertEquals($majorDegreeLevel->id, $newEnrollment->curriculum->major_degree_level_id);
        $this->assertEquals(1, $newEnrollment->curriculum->semester->name);
        $this->assertEquals(25, $newEnrollment->curriculum->generation->generations);
        $this->assertEquals('Morning', $newEnrollment->curriculum->studyShift->name);

        // Verify STU-EXIST was updated
        $existingStudent->refresh();
        $this->assertEquals('New', $existingStudent->userInformation->latin_first_name);
        $gender = $existingStudent->userInformation->gender;
        $this->assertEquals('female', $gender instanceof \BackedEnum ? $gender->value : $gender);
        $this->assertEquals('098765432', $existingStudent->userInformation->phone);

        // Verify STU-EXIST enrollment was created/updated to Year 2
        $existingEnrollment = StudentEnrollment::where('student_id', $existingStudent->id)->first();
        $this->assertNotNull($existingEnrollment);
        $this->assertEquals(2, $existingEnrollment->curriculum->year_level);
    }

    public function test_student_import_normalizes_spacing_and_hidden_unicode_characters()
    {
        // 1. Setup entities in DB with specific spaces and hidden ZWSP
        $academicYear = AcademicYear::create([
            'name' => '2022-2023',
            'generations' => 16,
        ]);

        \App\Models\Educational\Calendar\Semester::create([
            'academic_year_id' => $academicYear->id,
            'name' => '1',
        ]);

        // Shift with hidden zero-width space (ZWSP) e2 80 8b in the middle: 'ព្រឹក ច' . "\xe2\x80\x8b" . 'ស'
        $dbShiftName = 'ព្រឹក ច'."\xe2\x80\x8b".'ស';
        \App\Models\Educational\Timetable\StudyShift::create([
            'name' => $dbShiftName,
        ]);

        $faculty = Faculty::create(['name' => 'Faculty of IT']);
        $department = Department::create([
            'name' => 'Software Dev',
            'faculty_id' => $faculty->id,
        ]);

        // Major Name with spaces: 'អភិវឌ្ឍកម្មវិធីកុំព្យូទ័រ និងទូរស័ព្ទដៃ'
        $major = Major::create([
            'name' => 'អភិវឌ្ឍកម្មវិធីកុំព្យូទ័រ និងទូរស័ព្ទដៃ',
            'department_id' => $department->id,
        ]);

        $degreeLevel = DegreeLevel::create(['name' => 'បរិញ្ញាបត្រ']);
        $majorDegreeLevel = MajorDegreeLevel::create([
            'major_id' => $major->id,
            'degree_level_id' => $degreeLevel->id,
        ]);

        // 2. Prepare import row with variations in spacing, casing, and no hidden characters
        // 'ព្រឹក ចស' instead of DB's 'ព្រឹក ច\u200bស'
        $importShiftName = 'ព្រឹក ចស';

        $rows = new Collection([
            [
                'code_optional' => 'STU-NORM-1',
                'first_name_khmer' => 'ពិសិដ្ឋ',
                'last_name_khmer' => 'ស៊ា',
                'first_name_latin' => 'Piseth',
                'last_name_latin' => 'Sea',
                'gender_malefemale' => 'male',
                'date_of_birth_yyyy_mm_dd' => '2001-12-05',
                'phone' => '012999888',
                'email' => 'piseth@example.com',
                'major_name' => '  អភិវឌ្ឍកម្មវិធីកុំព្យូទ័រ   និងទូរស័ព្ទដៃ  ', // extra spacing
                'degree_level' => 'បរិញ្ញាបត្រ ', // trailing space
                'academic_year_name' => ' 2022-2023 ', // leading/trailing space
                'semester' => ' 1 ',
                'generation' => ' 16 ',
                'shift' => $importShiftName, // missing ZWSP
                'year_level_1_5' => '4',
            ],
        ]);

        $import = new StudentsImport;
        $import->collection($rows);

        $this->assertEquals(1, $import->getImportedCount());
        $this->assertEquals(0, $import->getSkippedCount());

        $student = Student::where('code', 'STU-NORM-1')->first();
        $this->assertNotNull($student);

        // Verify the enrollment created with correct normalized curriculum components
        $enrollment = StudentEnrollment::where('student_id', $student->id)->first();
        $this->assertNotNull($enrollment);
        $this->assertEquals(4, $enrollment->curriculum->year_level);
        $this->assertEquals($majorDegreeLevel->id, $enrollment->curriculum->major_degree_level_id);
        $this->assertEquals('1', $enrollment->curriculum->semester->name);
        $this->assertEquals(16, $enrollment->curriculum->generation->generations);
        $this->assertEquals($dbShiftName, $enrollment->curriculum->studyShift->name);
    }

    public function test_student_import_preserves_old_class_enrollment_history()
    {
        // 1. Setup Academic Year and Major
        $academicYear = AcademicYear::create([
            'name' => '2022-2023',
            'generations' => 16,
        ]);

        $semester = \App\Models\Educational\Calendar\Semester::create([
            'academic_year_id' => $academicYear->id,
            'name' => '1',
        ]);

        $shift = \App\Models\Educational\Timetable\StudyShift::create([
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
        $majorDegreeLevel = MajorDegreeLevel::create([
            'major_id' => $major->id,
            'degree_level_id' => $degreeLevel->id,
        ]);

        // Create Year 1 curriculum
        $curriculumYear1 = \App\Models\Educational\Curriculum\Curriculum::create([
            'major_degree_level_id' => $majorDegreeLevel->id,
            'academic_year_id' => $academicYear->id,
            'semester_id' => $semester->id,
            'generation_id' => $academicYear->id,
            'shift_id' => $shift->id,
            'year_level' => 1,
            'status' => 'active',
        ]);

        // 2. Create existing student and enroll them in Year 1 class (old class)
        $existingUser = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => bcrypt('password'),
        ]);
        $existingUserInfo = \App\Models\UserInformation\UserInformation::create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'latin_first_name' => 'John',
            'latin_last_name' => 'Doe',
            'gender' => 'male',
            'user_id' => $existingUser->id,
        ]);
        $student = Student::create([
            'code' => 'STU-HISTORY',
            'user_information_id' => $existingUserInfo->id,
            'academic_year_id' => $academicYear->id,
        ]);

        // Enroll in Year 1 curriculum (old class)
        $oldEnrollment = StudentEnrollment::create([
            'student_id' => $student->id,
            'curriculum_id' => $curriculumYear1->id,
            'academic_year_id' => $academicYear->id,
            'semester_id' => $semester->id,
            'status' => 'active',
        ]);

        // 3. Import the same student but for Year 2 class (new class)
        $rows = new Collection([
            [
                'code_optional' => 'STU-HISTORY',
                'first_name_khmer' => 'John',
                'last_name_khmer' => 'Doe',
                'first_name_latin' => 'John',
                'last_name_latin' => 'Doe',
                'gender_malefemale' => 'male',
                'date_of_birth_yyyy_mm_dd' => '2001-01-01',
                'phone' => '012345678',
                'email' => 'john@example.com',
                'major_name' => 'Software Engineering',
                'degree_level' => 'Bachelor',
                'academic_year_name' => '2022-2023',
                'semester' => '1',
                'generation' => '16',
                'shift' => 'Morning',
                'year_level_1_5' => '2', // Year 2 class
            ],
        ]);

        $import = new StudentsImport;
        $import->collection($rows);

        $this->assertEquals(1, $import->getImportedCount());

        // 4. Verify that student has BOTH enrollments (Year 1 and Year 2)
        $enrollments = StudentEnrollment::where('student_id', $student->id)->get();
        $this->assertCount(2, $enrollments);

        $enrollmentYear1 = $enrollments->firstWhere('curriculum_id', $curriculumYear1->id);
        $this->assertNotNull($enrollmentYear1);
        $this->assertEquals('active', $enrollmentYear1->status instanceof \BackedEnum ? $enrollmentYear1->status->value : $enrollmentYear1->status);

        $enrollmentYear2 = $enrollments->firstWhere('curriculum_id', '!=', $curriculumYear1->id);
        $this->assertNotNull($enrollmentYear2);
        $this->assertEquals(2, $enrollmentYear2->curriculum->year_level);
        $this->assertEquals('active', $enrollmentYear2->status instanceof \BackedEnum ? $enrollmentYear2->status->value : $enrollmentYear2->status);
    }

    public function test_student_filtering_by_shift_id_and_historical_class()
    {
        // 1. Setup entities
        $academicYear = AcademicYear::create([
            'name' => '2025-2026',
            'generations' => 18,
        ]);

        $semester = \App\Models\Educational\Calendar\Semester::create([
            'academic_year_id' => $academicYear->id,
            'name' => '1',
        ]);

        $shift = \App\Models\Educational\Timetable\StudyShift::create([
            'name' => 'ព្រឹក ចស',
        ]);

        $faculty = Faculty::create(['name' => 'IT Faculty']);
        $department = Department::create([
            'name' => 'IT Department',
            'faculty_id' => $faculty->id,
        ]);
        $major = Major::create([
            'name' => 'Computer Science',
            'department_id' => $department->id,
        ]);
        $degreeLevel = DegreeLevel::create(['name' => 'Bachelor']);
        $majorDegreeLevel = MajorDegreeLevel::create([
            'major_id' => $major->id,
            'degree_level_id' => $degreeLevel->id,
        ]);

        $curriculum = \App\Models\Educational\Curriculum\Curriculum::create([
            'major_degree_level_id' => $majorDegreeLevel->id,
            'academic_year_id' => $academicYear->id,
            'semester_id' => $semester->id,
            'generation_id' => $academicYear->id,
            'shift_id' => $shift->id,
            'year_level' => 4,
            'status' => 'active',
        ]);

        // 2. Create student
        $user = User::create([
            'name' => 'Alice Dev',
            'email' => 'alice@example.com',
            'password' => bcrypt('password'),
        ]);
        $userInfo = \App\Models\UserInformation\UserInformation::create([
            'first_name' => 'Alice',
            'last_name' => 'Dev',
            'latin_first_name' => 'Alice',
            'latin_last_name' => 'Dev',
            'gender' => 'female',
            'user_id' => $user->id,
        ]);
        $student = Student::create([
            'code' => 'STU-FILTER',
            'user_information_id' => $userInfo->id,
            'academic_year_id' => $academicYear->id,
        ]);

        // Enroll
        StudentEnrollment::create([
            'student_id' => $student->id,
            'curriculum_id' => $curriculum->id,
            'academic_year_id' => $academicYear->id,
            'semester_id' => $semester->id,
            'status' => 'active',
        ]);

        // 3. Filter by shift_id only (shifts_id sent from frontend)
        $filteredByShift = Student::filter(['shifts_id' => $shift->id])->get();
        $this->assertCount(1, $filteredByShift);
        $this->assertEquals($student->id, $filteredByShift->first()->id);

        // 4. Filter by academic_year_id AND shift_id AND semesters_id AND year_level AND major_degree_level_id
        $filters = [
            'academic_year_id' => $academicYear->id,
            'semesters_id' => $semester->id,
            'shifts_id' => $shift->id,
            'year_level' => 4,
            'major_degree_level_id' => $majorDegreeLevel->id,
        ];
        $filteredAll = Student::filter($filters)->get();
        $this->assertCount(1, $filteredAll);
        $this->assertEquals($student->id, $filteredAll->first()->id);
    }

    public function test_bulk_remove_class_removes_students_from_curriculum()
    {
        // 1. Setup entities
        $academicYear = AcademicYear::create([
            'name' => '2025-2026',
            'generations' => 18,
        ]);

        $semester = \App\Models\Educational\Calendar\Semester::create([
            'academic_year_id' => $academicYear->id,
            'name' => '1',
        ]);

        $shift = \App\Models\Educational\Timetable\StudyShift::create([
            'name' => 'ព្រឹក ចស',
        ]);

        $faculty = Faculty::create(['name' => 'IT Faculty']);
        $department = Department::create([
            'name' => 'IT Department',
            'faculty_id' => $faculty->id,
        ]);
        $major = Major::create([
            'name' => 'Computer Science',
            'department_id' => $department->id,
        ]);
        $degreeLevel = DegreeLevel::create(['name' => 'Bachelor']);
        $majorDegreeLevel = MajorDegreeLevel::create([
            'major_id' => $major->id,
            'degree_level_id' => $degreeLevel->id,
        ]);

        $curriculum = \App\Models\Educational\Curriculum\Curriculum::create([
            'major_degree_level_id' => $majorDegreeLevel->id,
            'academic_year_id' => $academicYear->id,
            'semester_id' => $semester->id,
            'generation_id' => $academicYear->id,
            'shift_id' => $shift->id,
            'year_level' => 4,
            'status' => 'active',
        ]);

        // 2. Create student
        $user = User::create([
            'name' => 'Bob Dev',
            'email' => 'bob@example.com',
            'password' => bcrypt('password'),
        ]);
        $userInfo = \App\Models\UserInformation\UserInformation::create([
            'first_name' => 'Bob',
            'last_name' => 'Dev',
            'latin_first_name' => 'Bob',
            'latin_last_name' => 'Dev',
            'gender' => 'male',
            'user_id' => $user->id,
        ]);
        $student = Student::create([
            'code' => 'STU-REMOVE',
            'user_information_id' => $userInfo->id,
            'academic_year_id' => $academicYear->id,
        ]);

        // Enroll in curriculum
        $enrollment = StudentEnrollment::create([
            'student_id' => $student->id,
            'curriculum_id' => $curriculum->id,
            'academic_year_id' => $academicYear->id,
            'semester_id' => $semester->id,
            'status' => 'active',
        ]);

        // 3. Setup permissions for delete request
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $permission = Permission::firstOrCreate(['name' => 'academic.students.delete']);
        $adminRole->givePermissionTo($permission);
        $admin->assignRole('Admin');

        // 4. Send request to bulk remove class endpoint
        $payload = [
            'student_ids' => [$student->id],
            'academic_year_id' => $academicYear->id,
            'semester_id' => $semester->id,
            'shift_id' => $shift->id,
            'major_degree_level_id' => $majorDegreeLevel->id,
            'year_level' => 4,
            'generation_id' => $academicYear->id,
        ];

        $response = $this->actingAs($admin)
            ->postJson('/students/bulk-remove-class', $payload);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        // 5. Verify that enrollment has been deleted
        $this->assertNull(StudentEnrollment::find($enrollment->id));
    }

    public function test_student_import_resolves_class_academic_year_correctly_based_on_year_level()
    {
        // 1. Setup Academic Years (starting 2022-2023, target 2025-2026)
        $startAy = AcademicYear::create([
            'name' => '2022-2023',
            'generations' => 16,
        ]);

        $targetAy = AcademicYear::create([
            'name' => '2025-2026',
            'generations' => 19,
        ]);

        $semester = \App\Models\Educational\Calendar\Semester::create([
            'academic_year_id' => $targetAy->id,
            'name' => '1',
        ]);

        $shift = \App\Models\Educational\Timetable\StudyShift::create([
            'name' => 'Morning',
        ]);

        $faculty = Faculty::create(['name' => 'Engineering Faculty']);
        $department = Department::create([
            'name' => 'IT Department',
            'faculty_id' => $faculty->id,
        ]);
        $major = Major::create([
            'name' => 'Software Dev',
            'department_id' => $department->id,
        ]);
        $degreeLevel = DegreeLevel::create(['name' => 'Bachelor']);
        $majorDegreeLevel = MajorDegreeLevel::create([
            'major_id' => $major->id,
            'degree_level_id' => $degreeLevel->id,
        ]);

        // 2. Prepare import row with starting year 2022-2023, but studying in Year Level 4 (target 2025-2026)
        $rows = new Collection([
            [
                'code_optional' => 'STU-SHIFT-TEST',
                'first_name_khmer' => 'សាន',
                'last_name_khmer' => 'សុក',
                'first_name_latin' => 'San',
                'last_name_latin' => 'Sok',
                'gender_malefemale' => 'male',
                'date_of_birth_yyyy_mm_dd' => '2002-05-20',
                'phone' => '012345678',
                'email' => 'shift@example.com',
                'major_name' => 'Software Dev',
                'degree_level' => 'Bachelor',
                'academic_year_name' => '2022-2023', // Student's admitted/starting year
                'semester' => '1',
                'generation' => '16',
                'shift' => 'Morning',
                'year_level_1_5' => '4', // Year 4 (requires class academic year = 2025-2026)
            ],
        ]);

        $import = new StudentsImport;
        $import->collection($rows);

        $this->assertEquals(1, $import->getImportedCount());

        $student = Student::where('code', 'STU-SHIFT-TEST')->first();
        $this->assertNotNull($student);
        // Student's registered year should be 2022-2023
        $this->assertEquals($startAy->id, $student->academic_year_id);

        // Enrollment should be created under target academic year (2025-2026)
        $enrollment = StudentEnrollment::where('student_id', $student->id)->first();
        $this->assertNotNull($enrollment);
        $this->assertEquals($targetAy->id, $enrollment->academic_year_id);
        $this->assertEquals(4, $enrollment->curriculum->year_level);
        $this->assertEquals($targetAy->id, $enrollment->curriculum->academic_year_id);
    }

    public function test_student_import_does_not_create_curriculum_if_disabled()
    {
        // 1. Setup Academic Years
        $startAy = AcademicYear::create([
            'name' => '2022-2023',
            'generations' => 16,
        ]);

        $faculty = Faculty::create(['name' => 'Engineering Faculty']);
        $department = Department::create([
            'name' => 'IT Department',
            'faculty_id' => $faculty->id,
        ]);
        $major = Major::create([
            'name' => 'Software Dev',
            'department_id' => $department->id,
        ]);
        $degreeLevel = DegreeLevel::create(['name' => 'Bachelor']);
        $majorDegreeLevel = MajorDegreeLevel::create([
            'major_id' => $major->id,
            'degree_level_id' => $degreeLevel->id,
        ]);

        // 2. Prepare import row with no existing curriculum
        $rows = new Collection([
            [
                'code_optional' => 'STU-NO-CURR',
                'first_name_khmer' => 'សាន',
                'last_name_khmer' => 'សុក',
                'first_name_latin' => 'San',
                'last_name_latin' => 'Sok',
                'gender_malefemale' => 'male',
                'date_of_birth_yyyy_mm_dd' => '2002-05-20',
                'phone' => '012345678',
                'email' => 'nocurr@example.com',
                'major_name' => 'Software Dev',
                'degree_level' => 'Bachelor',
                'academic_year_name' => '2022-2023',
                'semester' => '1',
                'generation' => '16',
                'shift' => 'Morning',
                'year_level_1_5' => '1',
            ],
        ]);

        // Pass false to disable auto-creation
        $import = new StudentsImport(false);
        $import->collection($rows);

        $this->assertEquals(0, $import->getImportedCount());
        $this->assertEquals(1, $import->getSkippedCount());
    }
}
