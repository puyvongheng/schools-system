<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Call other seeders
        $this->call([
            RolesAndPermissionsSeeder::class,
            PaymentMethodsSeeder::class,
            EducationalStructureSeeder::class,
            TeacherSeeder::class,
            CategorySeeder::class,
            TuitionFeeSeeder::class,
        ]);
    }
}
