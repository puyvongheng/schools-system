<?php

namespace Database\Seeders\Setup;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run()
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        // --- Define permission groups ---
        $permissionGroups = [
            'system' => [
                'users' => ['view', 'create', 'edit', 'delete'],
                'roles' => ['view', 'create', 'edit', 'delete'],
                'permissions' => ['view', 'create', 'edit', 'delete'],
                'monitor' => ['view', 'edit'],
                'dashboard' => ['view'],
                'banners' => ['view', 'create', 'edit', 'delete'],
                'payments' => ['view', 'create', 'edit', 'delete'],
                'activitylogs' => ['view', 'delete'],
            ],

            'cms' => [
                'posts' => ['view', 'create', 'edit', 'delete'],
                'categories' => ['view', 'create', 'edit', 'delete'],
                'tags' => ['view', 'create', 'edit', 'delete'],
            ],

            'finance' => [
                'payments' => ['view', 'create', 'edit', 'delete'],
                'methods' => ['view', 'create', 'edit', 'delete'],
            ],

            'academic' => [
                'students' => ['view', 'create', 'edit', 'delete', 'edit_own', 'bypass_validation'],
                'teachers' => ['view', 'create', 'edit', 'delete', 'bypass_validation'],
                'attendances' => ['view', 'create', 'edit', 'delete'],
                'academic_years' => ['view', 'create', 'edit', 'delete'],
                'applicants' => ['view', 'create', 'edit', 'delete'],

                'curriculums' => ['view', 'create', 'edit', 'delete'],
                'semesters' => ['view', 'create', 'edit', 'delete'],
                'rooms' => ['view', 'create', 'edit', 'delete'],
                'tuitionfees' => ['view', 'create', 'edit', 'delete'],
                'scores' => ['view', 'create', 'edit', 'delete'],
                'scoressettings' => ['view', 'create', 'edit', 'delete'],
                'structures' => ['view', 'create', 'edit', 'delete'],
                'scholarships' => ['view', 'create', 'edit', 'delete'],
                'studentstatuses' => ['view', 'create', 'edit', 'delete'],
                'timetables' => ['view', 'create', 'edit', 'delete'],
                'studentpayments' => ['view', 'create', 'edit', 'delete'],
                'announcements' => ['view', 'create', 'edit', 'delete'],
                'studentpaymentsverifystatus' => ['view', 'create', 'edit', 'delete'],
                'registrations' => ['view', 'create', 'edit', 'delete'],
            ],
            'evaluations' => [
                'evaluations' => ['view', 'create', 'edit', 'delete', 'bypass_faculty_filter'],
                'evaluationcriteria' => ['view', 'create', 'edit', 'delete'],
                'evaluationforms' => ['view', 'create', 'edit', 'delete'],
                'evaluationreports' => ['view', 'create', 'edit', 'delete'],
            ],

            'events' => [
                'events' => ['view', 'create', 'edit', 'delete'],
            ],
        ];

        // --- Flatten permissions and seed ---
        // Clean up old style permissions (containing '_') to avoid 'GLOBAL' clutter in UI
        $allPermissions = [];
        $actionKhmer = [
            'view' => 'មើល',
            'create' => 'បង្កើត',
            'edit' => 'កែប្រែ',
            'delete' => 'លុប',
            'edit_own' => 'កែប្រែរបស់ខ្លួន',
            'bypass_validation' => 'រំលងការត្រួតពិនិត្យ',
            'bypass_faculty_filter' => 'មើលមហាវិទ្យាល័យទាំងអស់',
        ];

        $actionEnglish = [
            'view' => 'View',
            'create' => 'Create',
            'edit' => 'Edit',
            'delete' => 'Delete',
            'edit_own' => 'Edit Own',
            'bypass_validation' => 'Bypass Validation',
            'bypass_faculty_filter' => 'View All Faculties',
        ];

        $moduleKhmer = [
            'users' => 'ការគ្រប់គ្រងអ្នកប្រើប្រាស់',
            'permissions' => 'ការគ្រប់គ្រងសិទ្ធិ',
            'roles' => 'ការគ្រប់គ្រងតួនាទី',
            'monitor' => 'ការត្រួតពិនិត្យប្រព័ន្ធ',
            'dashboard' => 'ផ្ទាំងគ្រប់គ្រង',
            'categories' => 'ប្រភេទ',
            'tags' => 'ស្លាក',
            'payments' => 'ការបង់ប្រាក់',
            'methods' => 'វិធីសាស្រ្តបង់ប្រាក់',
            'banners' => 'បដា (Banners)',

            'activitylogs' => 'ប្រវត្តិសកម្មភាព',
            'students' => 'ការគ្រប់គ្រងសិស្ស',
            'teachers' => 'ការគ្រប់គ្រងគ្រូបង្រៀន',
            'attendances' => 'ការគ្រប់គ្រងវត្តមាន',
            'academic_years' => 'ការគ្រប់គ្រងឆ្នាំសិក្សា',
            'curriculums' => 'ការគ្រប់គ្រងកម្មវិធីសិក្សា',
            'semesters' => 'ការគ្រប់គ្រងឆមាស',
            'rooms' => 'ការគ្រប់គ្រងបន្ទប់',
            'tuitionfees' => 'ការគ្រប់គ្រងថ្លៃសិក្សា',
            'cms' => 'ការគ្រប់គ្រងមាតិកា',
            'scores' => 'ការគ្រប់គ្រងពិន្ទុ',
            'scoressettings' => 'ការកំណត់ពិន្ទុ',
            'structures' => 'ការគ្រប់គ្រងរចនាសម្ព័ន្ធ',
            'scholarships' => 'ការគ្រប់គ្រងអាហារូបករណ៍',
            'studentstatuses' => 'ការគ្រប់គ្រងស្ថានភាពសិស្ស',
            'timetables' => 'ការគ្រប់គ្រងកាលវិភាគ',
            'studentpayments' => 'ការបង់ប្រាក់សិស្ស',
            'announcements' => 'ការប្រកាស',
            'posts' => 'អត្ថបទ',
            'studentpaymentsverifystatus' => 'ការផ្ទៀងផ្ទាត់ការបង់ប្រាក់',
            'evaluations' => 'ការវាយតម្លៃគ្រូ',
            'evaluationcriteria' => 'លក្ខណៈវិនិច្ឆ័យវាយតម្លៃ',
            'evaluationforms' => 'ទម្រង់វាយតម្លៃ',
            'evaluationreports' => 'របាយការណ៍វាយតម្លៃ',
            'registrations' => 'ការចុះឈ្មោះសិក្សា',
            'applicants' => 'ការចុះឈ្មោះចូលរៀន (Applicants)',
            'events' => 'ព្រឹត្តិការណ៍ (Events)',
        ];

        $moduleEnglish = [
            'users' => 'Users',
            'permissions' => 'Permissions',
            'roles' => 'Roles',
            'monitor' => 'Monitor',
            'dashboard' => 'Dashboard',
            'categories' => 'Categories',
            'tags' => 'Tags',
            'payments' => 'Payments',
            'methods' => 'Methods',
            'banners' => 'Banners',
            'activitylogs' => 'Activity Logs',
            'students' => 'Students',
            'teachers' => 'Teachers',
            'attendances' => 'Attendances',
            'academic_years' => 'Academic Years',
            'curriculums' => 'Curriculums',
            'semesters' => 'Semesters',
            'rooms' => 'Rooms',
            'tuitionfees' => 'Tuition Fees',
            'cms' => 'CMS',
            'scores' => 'Scores',
            'scoressettings' => 'Scores Settings',
            'structures' => 'Structures',
            'scholarships' => 'Scholarships',
            'studentstatuses' => 'Student Statuses',
            'timetables' => 'Timetables',
            'studentpayments' => 'Student Payments',
            'announcements' => 'Announcements',
            'posts' => 'Posts',
            'studentpaymentsverifystatus' => 'Payment Verification',
            'evaluations' => 'Evaluations',
            'evaluationcriteria' => 'Evaluation Criteria',
            'evaluationforms' => 'Evaluation Forms',
            'evaluationreports' => 'Evaluation Reports',
            'registrations' => 'Registrations',
            'applicants' => 'Applicants',
            'events' => 'Events',
        ];

        foreach ($permissionGroups as $group => $resources) {
            foreach ($resources as $resource => $actions) {
                foreach ($actions as $action) {
                    $permName = "{$group}.{$resource}.{$action}";
                    $allPermissions[] = $permName;

                    $actNameKh = $actionKhmer[$action] ?? $action;
                    $modNameKh = $moduleKhmer[$resource] ?? $resource;

                    $actNameEn = $moduleEnglish[$action] ?? $action;
                    $modNameEn = $moduleEnglish[$resource] ?? $resource;

                    Permission::firstOrCreate(
                        ['name' => $permName],
                        [
                            'module' => $resource, // Store English key
                            'action' => $action,   // Store English key
                            'display_name' => "{$actNameKh} {$modNameKh}"
                        ]
                    )->update([
                                'module' => $resource,
                                'action' => $action,
                                'display_name' => "{$actNameKh} {$modNameKh}"
                            ]);
                }
            }
        }

        // --- Define roles and assign permissions ---
        $roles = [

            // System roles
            // System roles
            'Admin' => [
                'display_name' => 'Administrator',
                'color' => '#f5222d',
                'level' => 100,
                'permissions' => $allPermissions,
                'route' => '/dashboard',
            ],

            'Guest' => [
                'display_name' => 'ភ្ញៀវ (Guest)',
                'color' => '#8c8c8c',
                'level' => 0,
                'permissions' => [],
                'route' => '/',
            ],

            // School roles
            'Teacher' => [
                'display_name' => 'គ្រូបង្រៀន (Teacher)',
                'color' => '#1890ff',
                'level' => 50,
                'permissions' => ['academic.students.view', 'academic.students.create', 'academic.students.edit', 'academic.students.edit_own', 'system.dashboard.view'],
                'route' => '/dashboard/teachers',
            ],

            'Student' => [
                'display_name' => 'និស្សិត (Student)',
                'color' => '#52c41a',
                'level' => 10,
                'permissions' => ['academic.students.view', 'system.dashboard.view'],
                'route' => '/dashboard/students',
            ],

            'Parent' => [
                'display_name' => 'អាណាព្យាបាល (Parent)',
                'color' => '#722ed1',
                'level' => 10,
                'permissions' => ['academic.students.view', 'system.dashboard.view'],
                'route' => '/dashboard/parents',
            ],

            'Accountant' => [
                'display_name' => 'គណនេយ្យករ (Accountant)',
                'color' => '#eb2f96',
                'level' => 60,
                'permissions' => ['academic.students.view', 'system.users.view', 'cms.posts.view', 'system.dashboard.view'],
                'route' => '/dashboard/accountants',
            ],
            'Evaluation' => [
                'display_name' => 'វាយតម្លៃគ្រូ (Evaluator)',
                'color' => '#fa8c16',
                'level' => 70,
                'permissions' => ['evaluations.evaluations.view', 'evaluations.evaluations.create', 'evaluations.evaluations.edit', 'evaluations.evaluations.delete', 'academic.students.view', 'academic.registrations.view', 'academic.registrations.create'],
                'route' => '/evaluation/dashboard',
            ],

            'AcademicManager' => [
                'display_name' => 'អ្នកគ្រប់គ្រងសិក្សា (Academic Manager)',
                'color' => '#13c2c2',
                'level' => 80,
                'permissions' => array_filter($allPermissions, function ($p) {
                    return str_starts_with($p, 'academic.') ||
                        str_starts_with($p, 'evaluations.') ||
                        str_starts_with($p, 'cms.') ||
                        in_array($p, ['system.dashboard.view', 'system.users.view']);
                }),
                'route' => '/dashboard',
            ],



        ];

        foreach ($roles as $roleName => $data) {
            $role = Role::firstOrCreate(['name' => $roleName]);

            $role->default_route = $data['route']; // 🎯 dynamic route
            $role->display_name = $data['display_name'] ?? $roleName;
            $role->color = $data['color'] ?? '#1890ff';
            $role->level = $data['level'] ?? 0;
            $role->save();

            $role->syncPermissions($data['permissions']);
        }


        // --- Assign Admin role to specific user ---
        $adminEmail = env('ADMIN_EMAIL');
        $adminPassword = env('ADMIN_PASSWORD');
        $adminName = env('ADMIN_NAME');
        $adminRole = env('ADMIN_ROLE');

        // --- Assign Admin role to specific user ---
        $user = User::where('email', $adminEmail)->first();
        if (!$user) {
            $user = User::create([
                'name' => $adminName,
                'email' => $adminEmail,
                'password' => Hash::make($adminPassword),
                'department' => 'Academic',
                'email_verified_at' => now(),


            ]);
            $this->command->info("✅ Created admin user: {$adminEmail} (password: {$adminPassword})");
        }
        $user->assignRole($adminRole);
        $this->command->info("✅ Assigned role '{$adminRole}' to user: {$adminEmail}");
    }
}
