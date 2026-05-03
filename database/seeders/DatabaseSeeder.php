<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Database\Seeders\Setup\RolesAndPermissionsSeeder;
use Database\Seeders\Finance\PaymentMethodsSeeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Call other seeders
        $this->call([
            RolesAndPermissionsSeeder::class,
            PaymentMethodsSeeder::class,
            \Database\Seeders\Educational\ScholarshipSeeder::class,
            \Database\Seeders\Educational\ScoreSeeder::class,
        ]);
    }
}
