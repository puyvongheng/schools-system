<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrderStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $statuses = [
            ['id' => 1, 'key' => 'pending', 'label' => 'មិនទាន់បង់ប្រាក់'],
            ['id' => 2, 'key' => 'paid', 'label' => 'បង់រួច/កំពុងរៀបចំ'],
            ['id' => 3, 'key' => 'ready', 'label' => 'រួចរាល់/វេចខ្ចប់'],
            ['id' => 4, 'key' => 'shipped', 'label' => 'កំពុងដឹកជញ្ជូន'],
            ['id' => 5, 'key' => 'delivered', 'label' => 'បានបញ្ជូន/ចប់'],
            ['id' => 6, 'key' => 'cancelled', 'label' => 'បោះបង់'],
        ];

        foreach ($statuses as $status) {
            DB::table('order_statuses')->updateOrInsert(
                ['id' => $status['id']],
                $status
            );
        }
    }
}
