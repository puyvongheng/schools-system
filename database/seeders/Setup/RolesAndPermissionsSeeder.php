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
            'deloper' => [
                'user' => ['view', 'create', 'edit', 'delete'],
                'permissions' => ['view', 'create', 'edit', 'delete'],
            ],
            // School-related permissions
            'school' => [
                'activitylog' => ['view'],
                'student' => ['view', 'create', 'edit', 'delete'],
                'teacher' => ['view', 'create', 'edit', 'delete'],
                'attendance' => ['view', 'create', 'edit', 'delete'],
                'announcments' => ['view', 'create', 'edit', 'delete'],
                'academic_years' => ['view', 'create', 'edit', 'delete'],
                'semesters' => ['view', 'create', 'edit', 'delete'],
                'rooms' => ['view', 'create', 'edit', 'delete'],
                'tuitionfees' => ['view', 'create', 'edit', 'delete'],
                'cms' => ['view', 'create', 'edit', 'delete'],
                'scores' => ['view', 'create', 'edit', 'delete'],
                'scoressettings' => ['view', 'create', 'edit', 'delete'],
                'structure' => ['view', 'create', 'edit', 'delete'],
                'scholarships' => ['view', 'create', 'edit', 'delete'],
                'studentstatus' => ['view', 'create', 'edit', 'delete'],
                'timetables' => ['view', 'create', 'edit', 'delete'],
                'studentpayments' => ['view', 'create', 'edit', 'delete'],
                'announcements' => ['view', 'create', 'edit', 'delete'],
                'studentpaymentsverifystatus' => ['view', 'create', 'edit', 'delete'],
            ],


        ];

        // --- Flatten permissions and seed ---
        $allPermissions = [];
        foreach ($permissionGroups as $group => $resources) {
            foreach ($resources as $resource => $actions) {
                foreach ($actions as $action) {
                    $permName = "{$action}_{$resource}";
                    $allPermissions[] = $permName;
                    Permission::firstOrCreate(['name' => $permName]);
                }
            }
        }

        // --- Define roles and assign permissions ---
        $roles = [

            // System roles
            // System roles
            'Admin' => [
                'permissions' => $allPermissions,
                'route' => '/dashboard',
            ],
            'Super-Admin' => [
                'permissions' => $allPermissions,
                'route' => '/dashboard',
            ],
            'Guest' => [
                'permissions' => [],
                'route' => '/',
            ],

            // School roles
            'Teacher' => [
                'permissions' => ['view_student', 'create_student', 'edit_student'],
                'route' => '/dashboard/teachers',
            ],
            'Student' => [
                'permissions' => ['view_student'],
                'route' => '/dashboard/students',
            ],
            'Parent' => [
                'permissions' => ['view_student'],
                'route' => '/dashboard/parents',
            ],
            'Staff' => [
                'permissions' => ['view_student', 'create_student', 'edit_student', 'view_user'],
                'route' => '/dashboard/staff',
            ],
            'Accountant' => [
                'permissions' => ['view_student', 'view_user', 'view_post'],
                'route' => '/dashboard/accountants',
            ],



        ];

        foreach ($roles as $roleName => $data) {
            $role = Role::firstOrCreate(['name' => $roleName]);

            $role->default_route = $data['route']; // 🎯 dynamic route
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
                'email_verified_at' => now(),


            ]);
            $this->command->info("✅ Created admin user: {$adminEmail} (password: {$adminPassword})");
        }
        $user->assignRole($adminRole);
        $this->command->info("✅ Assigned role '{$adminRole}' to user: {$adminEmail}");
    }
}
