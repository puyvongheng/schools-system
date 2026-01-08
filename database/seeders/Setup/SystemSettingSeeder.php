<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SystemSetting;

class SystemSettingSeeder extends Seeder
{
    public function run()
    {
        SystemSetting::insert([
            ['key' => 'max_active_users', 'value' => '200', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'max_requests_per_minute', 'value' => '60', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'max_requests_per_ip', 'value' => '50', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'session_timeout_minutes', 'value' => '120', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'system_mode', 'value' => 'normal', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
