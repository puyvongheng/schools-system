<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class LargeUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Fixed version of the SQL procedure for cPanel compatibility.
     */
    public function run(): void
    {
        // Use a transaction for high performance when inserting 10,000 records
        DB::transaction(function () {
            $now = now();
            
            for ($i = 1; $i <= 10000; $i++) {
                // 1. Insert User Information
                $userId = DB::table('user_information')->insertGetId([
                    'first_name'       => "Firstname_$i",
                    'last_name'        => "Lastname_$i",
                    'latin_first_name' => "LatinFirst_$i",
                    'latin_last_name'  => "LatinLast_$i",
                    'gender'           => ($i % 2 == 0) ? 'Male' : 'Female',
                    'dob'              => Carbon::parse('1995-01-01')->addDays(rand(0, 10000)),
                    'profession'       => 'Student',
                    'phone'            => '010' . str_pad(rand(0, 9999999), 7, '0', STR_PAD_LEFT),
                    'avatar'           => "avatar_$i.jpg",
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);

                // 2. Insert Student linked to that User Info
                DB::table('students')->insert([
                    'code'                        => 'STU' . str_pad($i, 5, '0', STR_PAD_LEFT),
                    'high_school_name_kh'         => "វិទ្យាល័យ_$i",
                    'high_school_graduation_year' => 2010 + rand(0, 15),
                    'scholarship_status'          => ($i % 5 == 0) ? 'Scholarship' : 'Normal',
                    'user_information_id'         => $userId,
                    'school_id'                   => 1,
                    'created_at'                  => $now,
                    'updated_at'                  => $now,
                ]);

                // Optional: Output progress every 1000 records
                if ($i % 1000 == 0) {
                    $this->command->info("Seeded $i users...");
                }
            }
        });
    }
}
