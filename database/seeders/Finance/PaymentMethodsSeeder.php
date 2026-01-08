<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// php artisan db:seed --class=PaymentMethodsSeeder

class PaymentMethodsSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('payment_methods')->insert([

            // 1. Bakong KHQR(OFFLINE)
            [
                'name' => 'Bakong KHQR',
                'slug' => 'bakong-khqr',
                'icon' => 'khqr.png',   // or full URL
                'description' => 'Pay using Bakong KHQR universal QR code.',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 2. Cash (OFFLINE)

            [
                'name' => 'Cash',
                'slug' => 'cash',
                'icon' => 'cash.png',
                'description' => 'Pay with cash (direct wallet top-up). (OFFLINE)',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 3. Wallet (ONLINE)

            [
                'name' => 'Wallet',
                'slug' => 'wallet',
                'icon' => 'wallet.png',
                'description' => 'Pay using internal wallet balance.',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],


            // ⭐ 4. Bank Transfer (OFFLINE)
            [
                'name' => 'Bank Transfer',
                'slug' => 'bank-transfer',
                'icon' => 'bank.png',
                'description' => 'Transfer money via bank and upload receipt.',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // ⭐ 5. Counter Payment (OFFICE PAY)
            [
                'name' => 'Pay at Store',
                'slug' => 'pay-at-store',
                'icon' => 'store.png',
                'description' => 'Make payment directly at our store.',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // ⭐ 6. Cash on Delivery (COD)
            [
                'name' => 'Pay on Delivery',
                'slug' => 'cod',
                'icon' => 'cod.png',
                'description' => 'Pay with cash when receiving products.',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // ⭐ 7. Agent Payment
            [
                'name' => 'Agent Payment',
                'slug' => 'agent-pay',
                'icon' => 'agent.png',
                'description' => 'Pay through our authorized agents.',
                'status' => 'inactive',
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // ⭐ 8. Invoice Upload (Offline Verify)
            [
                'name' => 'Invoice Upload',
                'slug' => 'invoice-upload',
                'icon' => 'invoice.png',
                'description' => 'Upload payment invoice for manual verification.',
                'status' => 'inactive',
                'created_at' => now(),
                'updated_at' => now(),
            ],

     

        ]);
    }
}
