<?php

namespace Database\Seeders;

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


                'studentpaymentsverifystatus' => ['view', 'create', 'edit', 'delete'],


                'studentpayments' => ['edit'],


            ],
            // Ecommerce-related permissions
            'shop' => [
                'shop' => ['manage'],
                'permissions' => ['view', 'create', 'edit', 'delete'],
                'roles' => ['view', 'create', 'edit', 'delete'],
                'post' => ['view', 'create', 'edit', 'delete'],
                'sales' => ['view', 'create', 'edit', 'delete', 'manage'],
                'product' => ['view', 'create', 'edit', 'delete'],
                'order' => ['view', 'create', 'edit', 'delete'],
                'inventory' => ['view']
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
            'Admin' => $allPermissions,
            'Super-Admin' => $allPermissions,
            'Moderator' => ['view_user', 'edit_user', 'view_post', 'delete_post'],
            'Editor' => ['view_post', 'create_post', 'edit_post'],
            'Viewer' => ['view_post'],
            'Guest' => [],

            // School roles
            'Teacher' => ['view_student', 'create_student', 'edit_student'],
            'Student' => ['view_student'],
            'Parent' => ['view_student'],
            'Staff' => ['view_student', 'create_student', 'edit_student', 'view_user'],
            'Accountant' => ['view_student', 'view_user', 'view_post'],
            'Librarian' => ['view_student', 'view_user', 'view_post'],
            'Receptionist' => ['view_student', 'create_student', 'view_user'],

            // Ecommerce roles
            'Seller' => ['view_post', 'create_post'],
            'BossSeller' => ['view_post', 'create_post', 'edit_post', 'delete_post', 'view_user', 'manage_sales'],
            'Buyer' => ['view_post'],

            // Generic user
            'User' => ['view_post'],
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate(['name' => $roleName]);
            $role->syncPermissions($rolePermissions);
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
            ]);
            $this->command->info("✅ Created admin user: {$adminEmail} (password: {$adminPassword})");
        }
        $user->assignRole($adminRole);
        $this->command->info("✅ Assigned role '{$adminRole}' to user: {$adminEmail}");
    }
}
