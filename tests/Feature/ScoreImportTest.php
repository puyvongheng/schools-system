<?php

namespace Tests\Feature;

use App\Models\Educational\Calendar\AcademicYear;
use App\Models\Educational\Calendar\Semester;
use App\Models\Educational\Curriculum\Curriculum;
use App\Models\Educational\Curriculum\CurriculumSubject;
use App\Models\Educational\Score\Score;
use App\Models\Educational\Score\ScoreType;
use App\Models\Educational\Structure\DegreeLevel;
use App\Models\Educational\Structure\Major;
use App\Models\Educational\Structure\MajorDegreeLevel;
use App\Models\Educational\Structure\Subject;
use App\Models\Educational\Structure\Faculty;
use App\Models\Educational\Structure\Department;
use App\Models\Educational\Student\Student;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Timetable\StudyShift;
use App\Models\User;
use App\Models\UserInformation\UserInformation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ScoreImportTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $academicYear;
    protected $semester;
    protected $majorDegreeLevel;
    protected $subject;
    protected $student;
    protected $enrollment;
    protected $scoreType;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Permissions
        Permission::firstOrCreate(['name' => 'scores.scores.view']);
        Permission::firstOrCreate(['name' => 'scores.scores.create']);

        // 2. User
        $this->user = User::factory()->create();
        $this->user->givePermissionTo(['scores.scores.view', 'scores.scores.create']);

        // 3. Academic Structure
        $this->academicYear = AcademicYear::create([
            'name' => '2026-2027',
            'generations' => '10',
            'status' => true,
        ]);
        $this->semester = Semester::create([
            'name' => 1,
            'academic_year_id' => $this->academicYear->id,
        ]);

        $faculty = Faculty::create(['name' => 'Faculty of Science']);
        $department = Department::create([
            'name' => 'Computer Science',
            'faculty_id' => $faculty->id,
        ]);

        $major = Major::create([
            'name' => 'Information Technology',
            'department_id' => $department->id,
        ]);
        $degreeLevel = DegreeLevel::create(['name' => 'Bachelor']);
        $this->majorDegreeLevel = MajorDegreeLevel::create([
            'major_id' => $major->id,
            'degree_level_id' => $degreeLevel->id,
        ]);

        $this->subject = Subject::create([
            'name' => 'Advanced Programming',
            'code' => 'CS301',
            'faculty_id' => $faculty->id,
        ]);
        $shift = StudyShift::create(['name' => 'Morning']);

        // 4. Curriculum
        $curriculum = Curriculum::create([
            'academic_year_id' => $this->academicYear->id,
            'major_degree_level_id' => $this->majorDegreeLevel->id,
            'semester_id' => $this->semester->id,
            'shift_id' => $shift->id,
            'year_level' => 1,
        ]);

        CurriculumSubject::create([
            'curriculum_id' => $curriculum->id,
            'subject_id' => $this->subject->id,
        ]);

        // 5. Score Types
        $this->scoreType = ScoreType::create([
            'name' => 'Attendance',
            'max_score' => 10,
            'min_score' => 0,
        ]);

        // 6. Student & Enrollment
        $userInfo = UserInformation::create([
            'first_name' => 'Sok',
            'last_name' => 'San',
            'gender' => 'male',
        ]);

        $this->student = Student::create([
            'code' => 'STU-TEST-001',
            'user_information_id' => $userInfo->id,
            'academic_year_id' => $this->academicYear->id,
        ]);

        $this->enrollment = StudentEnrollment::create([
            'student_id' => $this->student->id,
            'curriculum_id' => $curriculum->id,
        ]);
    }

    public function test_import_endpoints_require_auth_and_permission()
    {
        // Preview requires view permission
        $response = $this->post(route('educational.scores.import-preview'), []);
        $response->assertRedirect('/login');

        // Final requires create permission
        $response = $this->post(route('educational.scores.import-final'), []);
        $response->assertRedirect('/login');

        $userWithoutPermission = User::factory()->create();
        $response = $this->actingAs($userWithoutPermission)->post(route('educational.scores.import-preview'), []);
        $response->assertStatus(403);
    }

    public function test_import_final_saves_scores_in_database()
    {
        $this->withoutExceptionHandling();
        $rows = [
            [
                'enrollment_id' => $this->enrollment->id,
                'code' => 'STU-TEST-001',
                'is_valid' => true,
                'scores' => [
                    "type_{$this->scoreType->id}" => [
                        'new' => 8.5
                    ]
                ]
            ]
        ];

        $response = $this->actingAs($this->user)->post(route('educational.scores.import-final'), [
            'subject_id' => $this->subject->id,
            'semester_id' => $this->semester->id,
            'rows' => $rows
        ]);

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('imported_count', 1);

        $this->assertDatabaseHas('scores', [
            'student_enrollment_id' => $this->enrollment->id,
            'subject_id' => $this->subject->id,
            'score_type_id' => $this->scoreType->id,
            'score' => 8.5
        ]);
    }
}
