<?php

namespace Database\Seeders;

use Database\Seeders\Setup\RolesAndPermissionsSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Call other seeders
        $this->call([
            RolesAndPermissionsSeeder::class,
            \Database\Seeders\Educational\ScoreSeeder::class,
        ]);
    }
}
