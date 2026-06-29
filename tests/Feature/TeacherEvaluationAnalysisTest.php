<?php

namespace Tests\Feature;

use App\Models\Educational\Evaluation\Evaluation;
use App\Models\Educational\Evaluation\EvaluationCategory;
use App\Models\Educational\Evaluation\EvaluationCriteria;
use App\Models\Educational\Evaluation\EvaluationCriteriaGroup;
use App\Models\Educational\Evaluation\EvaluationForm;
use App\Models\Educational\Evaluation\EvaluationScore;
use App\Models\Educational\Teacher\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherEvaluationAnalysisTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_profile_shows_criteria_group_averages_and_recommendations()
    {
        // 1. Setup entities
        $admin = User::factory()->create();
        $admin->givePermissionTo(\Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'academic.teachers.view']));

        $faculty = \App\Models\Educational\Structure\Faculty::create(['name' => 'Faculty of Engineering']);
        $department = \App\Models\Educational\Structure\Department::create([
            'name' => 'CS Department',
            'faculty_id' => $faculty->id,
        ]);

        $teacherUser = User::factory()->create();
        $userInfo = \App\Models\UserInformation\UserInformation::create([
            'user_id' => $teacherUser->id,
            'first_name' => 'Sok',
            'last_name' => 'San',
            'gender' => 'male',
        ]);

        $teacher = Teacher::create([
            'code' => 'TCH-TEST-99',
            'user_information_id' => $userInfo->id,
            'departments_id' => $department->id,
            'position' => 'teacher',
        ]);

        // Criteria Groups
        $groupPunctuality = EvaluationCriteriaGroup::create(['name' => 'ការគោរពពេលវេលា និងវិន័យ']);
        $groupAttire = EvaluationCriteriaGroup::create(['name' => 'សម្លៀកបំពាក់ និងសីលធម៌បង្រៀន']);

        // Evaluation Category & Forms
        $category = EvaluationCategory::create([
            'name' => 'Standard Teacher Evaluation Form',
            'is_active' => true,
        ]);

        $academicYear = \App\Models\Educational\Calendar\AcademicYear::create([
            'name' => '2025-2026',
            'generations' => 16,
            'status' => true,
        ]);

        $semester = \App\Models\Educational\Calendar\Semester::create([
            'name' => 'Semester 1',
            'academic_year_id' => $academicYear->id,
            'status' => true,
        ]);

        $degree = \App\Models\Educational\Structure\DegreeLevel::create(['name' => 'Bachelor']);
        $major = \App\Models\Educational\Structure\Major::create([
            'name' => 'CS',
            'department_id' => $department->id,
        ]);
        $mdl = \App\Models\Educational\Structure\MajorDegreeLevel::create([
            'major_id' => $major->id,
            'degree_level_id' => $degree->id,
        ]);

        $shift = \App\Models\Educational\Timetable\StudyShift::create(['name' => 'Morning']);

        $form = EvaluationForm::create([
            'category_id' => $category->id,
            'title' => 'Evaluation Form Q1',
            'academic_year_id' => $academicYear->id,
            'semester_id' => $semester->id,
            'major_degree_level_id' => $mdl->id,
            'study_shift_id' => $shift->id,
            'year_level' => 2,
            'is_active' => true,
        ]);

        // Criteria linked to groups
        $crit1 = EvaluationCriteria::create([
            'category_id' => $category->id,
            'criteria_group_id' => $groupPunctuality->id,
            'code' => '1',
            'question' => 'Punctuality question',
            'sort_order' => 1,
        ]);

        $crit2 = EvaluationCriteria::create([
            'category_id' => $category->id,
            'criteria_group_id' => $groupAttire->id,
            'code' => '2',
            'question' => 'Attire question',
            'sort_order' => 2,
        ]);

        // 2. Submit evaluation (Excellent score for Punctuality, Low score for Attire)
        $eval = Evaluation::create([
            'form_id' => $form->id,
            'teacher_id' => $teacher->id,
            'good_points' => 'Great punctuality',
            'improvements' => 'Needs formal attire',
            'hashed_student_token' => 'mock_token_1',
        ]);

        EvaluationScore::create([
            'evaluation_id' => $eval->id,
            'criteria_id' => $crit1->id,
            'score' => 5, // Punctuality
        ]);

        EvaluationScore::create([
            'evaluation_id' => $eval->id,
            'criteria_id' => $crit2->id,
            'score' => 2, // Attire
        ]);

        // 3. Make the request to teacher show page
        $response = $this->actingAs($admin)->get(route('teachers.show', $teacher->id));
        $response->assertOk();

        // 4. Retrieve data from Inertia
        $evaluationData = $response->original->getData()['page']['props']['evaluationData'];

        $this->assertTrue($evaluationData['has_evaluations']);
        $this->assertEquals(1, $evaluationData['total_responses']);

        $groups = collect($evaluationData['groups']);
        $punctualityGroup = $groups->firstWhere('group_id', $groupPunctuality->id);
        $attireGroup = $groups->firstWhere('group_id', $groupAttire->id);

        $this->assertNotNull($punctualityGroup);
        $this->assertNotNull($attireGroup);

        $this->assertEquals(5.0, (float) $punctualityGroup['average_score']);
        $this->assertEquals(2.0, (float) $attireGroup['average_score']);

        // Check recommendations
        $strengths = collect($evaluationData['strengths']);
        $improvements = collect($evaluationData['improvements']);

        $this->assertTrue($strengths->contains(fn ($s) => $s['group_id'] === $groupPunctuality->id));
        $this->assertTrue($improvements->contains(fn ($i) => $i['group_id'] === $groupAttire->id));

        $this->assertStringContainsString('ការគោរពពេលវេលា និងវិន័យ', $strengths->firstWhere('group_id', $groupPunctuality->id)['feedback']);
        $this->assertStringContainsString('សម្លៀកបំពាក់ និងសីលធម៌បង្រៀន', $improvements->firstWhere('group_id', $groupAttire->id)['feedback']);
    }

    public function test_teacher_evaluation_report_analysis_page_shows_criteria_group_averages_and_recommendations()
    {
        // 1. Setup entities
        $admin = User::factory()->create();
        $admin->givePermissionTo(\Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'evaluations.evaluations.view']));

        $faculty = \App\Models\Educational\Structure\Faculty::create(['name' => 'Faculty of Engineering']);
        $department = \App\Models\Educational\Structure\Department::create([
            'name' => 'CS Department',
            'faculty_id' => $faculty->id,
        ]);

        $teacherUser = User::factory()->create();
        $userInfo = \App\Models\UserInformation\UserInformation::create([
            'user_id' => $teacherUser->id,
            'first_name' => 'Sok',
            'last_name' => 'San',
            'gender' => 'male',
        ]);

        $teacher = Teacher::create([
            'code' => 'TCH-TEST-99',
            'user_information_id' => $userInfo->id,
            'departments_id' => $department->id,
            'position' => 'teacher',
        ]);

        // Criteria Groups
        $groupPunctuality = EvaluationCriteriaGroup::create(['name' => 'ការគោរពពេលវេលា និងវិន័យ']);
        $groupAttire = EvaluationCriteriaGroup::create(['name' => 'សម្លៀកបំពាក់ និងសីលធម៌បង្រៀន']);

        // Evaluation Category & Forms
        $category = EvaluationCategory::create([
            'name' => 'Standard Teacher Evaluation Form',
            'is_active' => true,
        ]);

        $academicYear = \App\Models\Educational\Calendar\AcademicYear::create([
            'name' => '2025-2026',
            'generations' => 16,
            'status' => true,
        ]);

        $semester = \App\Models\Educational\Calendar\Semester::create([
            'name' => 'Semester 1',
            'academic_year_id' => $academicYear->id,
            'status' => true,
        ]);

        $degree = \App\Models\Educational\Structure\DegreeLevel::create(['name' => 'Bachelor']);
        $major = \App\Models\Educational\Structure\Major::create([
            'name' => 'CS',
            'department_id' => $department->id,
        ]);
        $mdl = \App\Models\Educational\Structure\MajorDegreeLevel::create([
            'major_id' => $major->id,
            'degree_level_id' => $degree->id,
        ]);

        $shift = \App\Models\Educational\Timetable\StudyShift::create(['name' => 'Morning']);

        $form = EvaluationForm::create([
            'category_id' => $category->id,
            'title' => 'Evaluation Form Q1',
            'academic_year_id' => $academicYear->id,
            'semester_id' => $semester->id,
            'major_degree_level_id' => $mdl->id,
            'study_shift_id' => $shift->id,
            'year_level' => 2,
            'is_active' => true,
        ]);

        // Criteria linked to groups
        $crit1 = EvaluationCriteria::create([
            'category_id' => $category->id,
            'criteria_group_id' => $groupPunctuality->id,
            'code' => '1',
            'question' => 'Punctuality question',
            'sort_order' => 1,
        ]);

        $crit2 = EvaluationCriteria::create([
            'category_id' => $category->id,
            'criteria_group_id' => $groupAttire->id,
            'code' => '2',
            'question' => 'Attire question',
            'sort_order' => 2,
        ]);

        // Submit evaluation
        $eval = Evaluation::create([
            'form_id' => $form->id,
            'teacher_id' => $teacher->id,
            'good_points' => 'Great punctuality',
            'improvements' => 'Needs formal attire',
            'hashed_student_token' => 'mock_token_1',
        ]);

        EvaluationScore::create([
            'evaluation_id' => $eval->id,
            'criteria_id' => $crit1->id,
            'score' => 5, // Punctuality
        ]);

        EvaluationScore::create([
            'evaluation_id' => $eval->id,
            'criteria_id' => $crit2->id,
            'score' => 2, // Attire
        ]);

        // 3. Make the request to teacher analysis report page
        $response = $this->actingAs($admin)->get(route('evaluation.reports.teacher', $teacher->id));
        $response->assertOk();

        // 4. Retrieve data from Inertia
        $evaluationData = $response->original->getData()['page']['props']['evaluationData'];

        $this->assertTrue($evaluationData['has_evaluations']);
        $this->assertEquals(1, $evaluationData['total_responses']);

        $groups = collect($evaluationData['groups']);
        $punctualityGroup = $groups->firstWhere('group_id', $groupPunctuality->id);
        $attireGroup = $groups->firstWhere('group_id', $groupAttire->id);

        $this->assertNotNull($punctualityGroup);
        $this->assertNotNull($attireGroup);

        $this->assertEquals(5.0, (float) $punctualityGroup['average_score']);
        $this->assertEquals(2.0, (float) $attireGroup['average_score']);

        // Check recommendations
        $strengths = collect($evaluationData['strengths']);
        $improvements = collect($evaluationData['improvements']);

        $this->assertTrue($strengths->contains(fn ($s) => $s['group_id'] === $groupPunctuality->id));
        $this->assertTrue($improvements->contains(fn ($i) => $i['group_id'] === $groupAttire->id));
    }

    public function test_teacher_evaluation_report_word_export_works()
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo(\Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'evaluations.evaluations.view']));

        $teacherUser = User::factory()->create();
        $userInfo = \App\Models\UserInformation\UserInformation::create([
            'user_id' => $teacherUser->id,
            'first_name' => 'Sok',
            'last_name' => 'San',
            'gender' => 'male',
        ]);
        $teacher = Teacher::create([
            'code' => 'TCH-TEST-99',
            'user_information_id' => $userInfo->id,
            'position' => 'teacher',
        ]);

        $response = $this->actingAs($admin)->get(route('evaluation.reports.teacher.summaryWord', $teacher->id));
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $response->assertOk();
    }
}
