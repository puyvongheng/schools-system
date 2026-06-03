<?php

namespace Database\Seeders\Setup;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CambodiaGeographySeeder extends Seeder
{
    public function run(): void
    {
        $sql = file_get_contents(database_path('sql/cambodia_geography.sql'));
        DB::unprepared($sql);
    }
}
