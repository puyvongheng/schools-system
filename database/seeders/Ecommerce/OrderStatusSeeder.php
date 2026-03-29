<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Ecommerce\Orders\OrderStatus;

class OrderStatusSeeder extends Seeder
{
    public function run()
    {
        $statuses = [
            [
                'key'   => 'pending',
                'label' => 'កំពុងរង់ចាំ',
                'color' => '#6B7280', // gray
                'icon'  => 'ClockCircleOutlined',
                'order' => 1,
            ],
            [
                'key'   => 'paid',
                'label' => 'បានបង់ប្រាក់',
                'color' => '#3B82F6', // blue
                'icon'  => 'CheckCircleOutlined',
                'order' => 2,
            ],
            [
                'key'   => 'preparing',
                'label' => 'កំពុងរៀបចំ',
                'color' => '#F59E0B', // yellow
                'icon'  => 'LoadingOutlined',
                'order' => 3,
            ],
            [
                'key'   => 'shipped',
                'label' => 'បានដឹកចេញ',
                'color' => '#8B5CF6', // purple
                'icon'  => 'CarOutlined',
                'order' => 4,
            ],
            [
                'key'   => 'delivered',
                'label' => 'ដល់ជូនអតិថិជន',
                'color' => '#10B981', // green
                'icon'  => 'SmileOutlined',
                'order' => 5,
            ],
            [
                'key'   => 'cancelled',
                'label' => 'បោះបង់ការកម្មង់',
                'color' => '#EF4444', // red
                'icon'  => 'CloseCircleOutlined',
                'order' => 6,
            ],
        ];

        foreach ($statuses as $status) {
            OrderStatus::updateOrCreate(['key' => $status['key']], $status);
        }
    }
}
