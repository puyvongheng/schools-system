<?php

namespace Database\Seeders\Finance;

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
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 2. Cash (OFFLINE)

            [
                'name' => 'Cash',
                'slug' => 'cash',
                'icon' => 'cash.png',
                'description' => 'Pay with cash (direct wallet top-up). (OFFLINE)',
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // 3. Wallet (ONLINE)

            [
                'name' => 'Wallet',
                'slug' => 'wallet',
                'icon' => 'wallet.png',
                'description' => 'Pay using internal wallet balance.',
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // ⭐ 8. Invoice Upload (Offline Verify)
            [
                'name' => 'Invoice Upload',
                'slug' => 'invoice-upload',
                'icon' => 'invoice.png',
                'description' => 'Upload payment invoice for manual verification.',
                'status' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],

        ]);
    }
}
