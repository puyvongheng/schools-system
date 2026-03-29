<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Ecommerce\Orders\ShippingStatus;

class ShippingStatusSeeder extends Seeder
{
    public function run()
    {
        $statuses = [
            [
                'code'       => 'pending',
                'label'      => 'កំពុងរង់ចាំដឹក',
                'color'      => '#6B7280',
                'icon'       => 'ClockCircleOutlined',
                'sort_order' => 1,
                'is_active'  => true,
            ],
            [
                'code'       => 'pickup',
                'label'      => 'អ្នកដឹកយកទំនិញ',
                'color'      => '#3B82F6',
                'icon'       => 'EnvironmentOutlined',
                'sort_order' => 2,
                'is_active'  => true,
            ],
            [
                'code'       => 'in_transit',
                'label'      => 'កំពុងដឹកជញ្ជូន',
                'color'      => '#F59E0B',
                'icon'       => 'CarOutlined',
                'sort_order' => 3,
                'is_active'  => true,
            ],
            [
                'code'       => 'arrived_center',
                'label'      => 'ដល់មជ្ឈមណ្ឌលដឹកជញ្ជូន',
                'color'      => '#8B5CF6',
                'icon'       => 'HomeOutlined',
                'sort_order' => 4,
                'is_active'  => true,
            ],
            [
                'code'       => 'out_for_delivery',
                'label'      => 'កំពុងបញ្ជូនទៅអតិថិជន',
                'color'      => '#2563EB',
                'icon'       => 'SendOutlined',
                'sort_order' => 5,
                'is_active'  => true,
            ],
            [
                'code'       => 'delivered',
                'label'      => 'បានដល់',
                'color'      => '#10B981',
                'icon'       => 'SmileOutlined',
                'sort_order' => 6,
                'is_active'  => true,
            ],
            [
                'code'       => 'failed',
                'label'      => 'ដឹកជញ្ជូនបរាជ័យ',
                'color'      => '#EF4444',
                'icon'       => 'CloseCircleOutlined',
                'sort_order' => 99,
                'is_active'  => true,
            ],
        ];

        foreach ($statuses as $status) {
            ShippingStatus::updateOrCreate(['code' => $status['code']], $status);
        }
    }
}
