<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Ecommerce\Subscriptions\SubscriptionService;
use App\Models\Ecommerce\Subscriptions\SubscriptionPlan;

class SubscriptionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. AI & Writing Services
        $ai = SubscriptionService::updateOrCreate(
            ['service_code' => 'AI_PRO'],
            [
                'service_name' => 'AI Assistants',
                'description'  => 'Unlock powerful AI models like GPT-4o and Claude 3.5.',
                'icon'         => 'ThunderboltFilled',
                'color'        => '#722ed1',
                'category'     => 'AI',
                'is_featured'  => true,
            ]
        );

        SubscriptionPlan::updateOrCreate(
            ['plan_code' => 'AI_PLUS'],
            [
                'service_id'   => $ai->id,
                'plan_name'    => 'Plus',
                'price'        => 20.00,
                'price_yearly' => 16.00,
                'billing_cycle'=> 'monthly',
                'is_popular'   => true,
                'features'     => ['GPT-4o Access', 'DALL-E Image Gen', 'Priority Support', 'Early access to new features'],
            ]
        );

        SubscriptionPlan::updateOrCreate(
            ['plan_code' => 'AI_TEAM'],
            [
                'service_id'   => $ai->id,
                'plan_name'    => 'Team',
                'price'        => 30.00,
                'price_yearly' => 25.00,
                'billing_cycle'=> 'monthly',
                'features'     => ['Everything in Plus', 'Admin Console', 'Shared Workspace', 'Data Privacy Control'],
            ]
        );

        // 2. Design & Creative
        $design = SubscriptionService::updateOrCreate(
            ['service_code' => 'DESIGN_HUB'],
            [
                'service_name' => 'Creative Cloud',
                'description'  => 'Professional tools for designers and content creators.',
                'icon'         => 'RocketOutlined',
                'color'        => '#1677ff',
                'category'     => 'Design',
            ]
        );

        SubscriptionPlan::updateOrCreate(
            ['plan_code' => 'DSGN_PRO'],
            [
                'service_id'   => $design->id,
                'plan_name'    => 'Pro Design',
                'price'        => 15.00,
                'price_yearly' => 12.00,
                'billing_cycle'=> 'monthly',
                'is_popular'   => true,
                'features'     => ['100GB Cloud Storage', 'Premium Assets', 'Background Remover', 'Magic Switch'],
            ]
        );

        // 3. Video Editing
        $video = SubscriptionService::updateOrCreate(
            ['service_code' => 'VIDEO_EDIT'],
            [
                'service_name' => 'Video Master',
                'description'  => 'Edit videos like a pro with 4K export and templates.',
                'icon'         => 'FireFilled',
                'color'        => '#ff4d4f',
                'category'     => 'Video',
            ]
        );

        SubscriptionPlan::updateOrCreate(
            ['plan_code' => 'VID_CREATOR'],
            [
                'service_id'   => $video->id,
                'plan_name'    => 'Creator',
                'price'        => 10.00,
                'price_yearly' => 8.00,
                'billing_cycle'=> 'monthly',
                'features'     => ['4K 60FPS Export', 'Auto Captions', 'Exclusive Effects', 'No Watermark'],
            ]
        );

        // 4. POS Support
        $pos = SubscriptionService::updateOrCreate(
            ['service_code' => 'POS_SYSTEM'],
            [
                'service_name' => 'POS System',
                'description'  => 'Advanced POS for retail and restaurants.',
                'icon'         => 'ShopOutlined',
                'color'        => '#52c41a',
                'category'     => 'Retail',
                'is_featured'  => true,
            ]
        );

        SubscriptionPlan::updateOrCreate(
            ['plan_code' => 'POS_RETAIL'],
            [
                'service_id'   => $pos->id,
                'plan_name'    => 'Retail POS',
                'price'        => 39.00,
                'price_yearly' => 29.00,
                'billing_cycle'=> 'monthly',
                'is_popular'   => true,
                'features'     => ['Unlimited Sales', 'Inventory Sync', 'Digital Receipts', 'Basic Reports'],
            ]
        );

        SubscriptionPlan::updateOrCreate(
            ['plan_code' => 'POS_ENT'],
            [
                'service_id'   => $pos->id,
                'plan_name'    => 'Enterprise POS',
                'price'        => 89.00,
                'price_yearly' => 69.00,
                'billing_cycle'=> 'monthly',
                'features'     => ['Multi-location', 'Ingredient Tracking', 'Table Management', 'Advanced Analytics'],
            ]
        );
    }
}
