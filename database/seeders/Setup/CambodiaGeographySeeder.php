<?php

namespace Database\Seeders\Setup;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class CambodiaGeographySeeder extends Seeder
{
    public function run(): void
    {
        // Put your file exactly here → database/sql/cambodia_geography.sql
        $sqlFilePath = database_path('sql/cambodia_geography.sql');

        if (!File::exists($sqlFilePath)) {
            $this->command->error('SQL file not found!');
            $this->command->info('Please put the file at: ' . $sqlFilePath);
            return;
        }

        $this->command->info('Starting import of Cambodia geography (this can take 10–60 seconds)...');

        // For MySQL only
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::statement('SET UNIQUE_CHECKS=0;');
        DB::statement('SET sql_mode = "";'); // disable ONLY_FULL_GROUP_BY etc. off

        // Prevent PHP timeout & memory crash
        set_time_limit(0);
        ini_set('memory_limit', '1024M');

        try {
            $sql = File::get($sqlFilePath);

            // Clean the dump automatically (removes everything that breaks the import)
            $sql = preg_replace([
                '/\/\*(.|[\r\n])*?\*\//m',          // multi-line comments /* ... */
                '/--.*\n/',                          // single-line comments --
                '/^SET\s+.*/mi',                     // SET sql_mode, SET NAMES etc.
                '/^\/\*!.*?\*\//s',                  // /*!40101 SET ... */
                '/^DELIMITER.*/mi',                  // DELIMITER ;;
                '/DEFINER=[^*]*\*/',                 // DEFINER=`root`@`localhost`
                '/^USE\s+`?[a-zA-Z0-9_]+`?\s*;/mi',  // USE `database`;
                '/^\x{FEFF}/u',                // UTF-8 BOM
            ], '', $sql);

            // Split into individual statements and run one by one (safest for huge files)
            // Split by semicolon followed by a newline to avoid splitting inside strings
            $statements = array_filter(array_map('trim', preg_split('/;(?:\r\n|\r|\n)/', $sql)));

            $total = count($statements);
            $this->command->getOutput()->progressStart($total);

            foreach ($statements as $statement) {
                if (strlen($statement) > 10) {
                    DB::statement($statement);
                }
                $this->command->getOutput()->progressAdvance();
            }

            $this->command->getOutput()->progressFinish();

            $this->command->newLine();
            $this->command->info('Cambodia provinces, districts, communes & villages imported successfully!');
        } catch (\Throwable $e) {
            $this->command->error('Import failed: ' . $e->getMessage());
            if (isset($statement)) {
                $this->command->warn('Failing statement: ' . substr($statement, 0, 300) . '...');
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            DB::statement('SET UNIQUE_CHECKS=1;');
        }
    }
}
