<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\UserInformation; // Assuming this model exists
use App\Models\Educational\Teacher;
use App\Models\Educational\School;
use App\Models\Brand; // Assuming this model exists
use Spatie\Permission\Models\Role;

class TeacherSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $teacherUserEmail = 'vongheng2019@example.com';
        $teacherPassword = 'password';

        // 1. Ensure the 'Teacher' role exists (Requires RolesAndPermissionsSeeder to run first)
        $teacherRole = Role::where('name', 'Teacher')->first();
        if (!$teacherRole) {
            $this->command->error('The "Teacher" role does not exist. Please run RolesAndPermissionsSeeder first.');
            return;
        }

        // 2. Create a default Brand and School for context
        $brand = Brand::firstOrCreate(['name' => 'Default Brand', 'code' => 'DFAULT']);
        $school = School::firstOrCreate(
            ['code' => 'SCHOOL001'],
            [
                'name' => 'Primary School Campus 1',
                'brand_id' => $brand->id,
                'address' => '123 Main St, Phnom Penh',
                'phone' => '099-123-456',
                'email' => 'contact@school.edu',
                'is_main_branch' => true,
            ]
        );
        $this->command->info("✅ Ensured default School is present: {$school->name}");


        // 3. Create or find the User
        $user = User::where('email', $teacherUserEmail)->first();
        if (!$user) {
            $user = User::create([
                'name' => 'Vong Heng',
                'email' => $teacherUserEmail,
                'password' => Hash::make($teacherPassword),
            ]);
            $this->command->info("✅ Created teacher user: {$teacherUserEmail} (password: {$teacherPassword})");
        }

        // 4. Assign the 'Teacher' role
        if (!$user->hasRole('Teacher')) {
            $user->assignRole($teacherRole);
            $this->command->info("✅ Assigned 'Teacher' role to {$user->email}");
        }


        // 5. Define teacher profile data
        $teacherData = [
            'code' => 'TCHR' . $user->id,
            'school_id' => $school->id,
            'position' => 'Senior Mathematics Teacher',
        ];

        // 6. Define user information data
        $userInfoData = [
            'first_name' => 'Vong',
            'last_name' => 'Heng',
            'gender' => 'male',
            'date_of_birth' => '1985-05-20',
            'phone_number' => '098-765-432',
        ];

        // 7. Create or update the Teacher profile
        $teacher = Teacher::where('user_id', $user->id)->first();
        if ($teacher) {
            $teacher->updateWithUserInformation($teacherData, $userInfoData);
            $this->command->info("✅ Updated existing Teacher profile for: {$user->email}");
        } else {
            Teacher::createWithUserInformation($user, $teacherData, $userInfoData);
            $this->command->info("✅ Created new Teacher profile for: {$user->email}");
        }
    }
}
