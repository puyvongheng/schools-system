<?php

namespace Database\Seeders\Guesthouse;

use Illuminate\Database\Seeder;
use App\Models\Guesthouse\GuesthouseRoom;
use App\Models\Guesthouse\GuesthouseGuest;
use App\Models\Guesthouse\GuesthouseBooking;
use App\Models\Guesthouse\GuesthousePayment;
use App\Models\Guesthouse\GuesthouseInvoice;
use App\Models\Guesthouse\GuesthouseAmenity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GuesthouseSeeder extends Seeder
{
    public function run()
    {
        // 0. Cleanup
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        GuesthouseInvoice::truncate();
        GuesthousePayment::truncate();
        GuesthouseBooking::truncate();
        GuesthouseGuest::truncate();
        GuesthouseRoom::truncate();
        GuesthouseAmenity::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 1. Amenities Catalog
        $amenityList = [
            ['name' => 'Air Conditioning', 'name_kh' => 'ម៉ាស៊ីនត្រជាក់', 'icon' => 'snowflake', 'color' => 'blue'],
            ['name' => 'TV', 'name_kh' => 'ទូរទស្សន៍', 'icon' => 'desktop', 'color' => 'orange'],
            ['name' => 'Free Wi-Fi', 'name_kh' => 'វ៉ាយហ្វាយ', 'icon' => 'wifi', 'color' => 'green'],
            ['name' => 'Mini Fridge', 'name_kh' => 'ទូរទឹកកក', 'icon' => 'kitchen-set', 'color' => 'cyan'],
            ['name' => 'Hot Shower', 'name_kh' => 'ទឹកក្តៅ', 'icon' => 'hot-tub', 'color' => 'red'],
            ['name' => 'Cleaning Service', 'name_kh' => 'សេវាកម្មសម្អាត', 'icon' => 'broom', 'color' => 'purple'],
        ];
        foreach ($amenityList as $amn) {
            GuesthouseAmenity::create($amn);
        }
        $allAmenities = GuesthouseAmenity::all();

        // 2. Rooms - 40 items
        $types = ['standard', 'deluxe', 'vip'];
        $descriptionsKh = [
            'standard' => 'បន្ទប់ស្ដង់ដារ មានផាសុកភាព និងតម្លៃសមរម្យ',
            'deluxe' => 'បន្ទប់ដឺលុយស៍ បំពាក់ដោយគ្រឿងសង្ហារឹមទំនើប និងធំទូលាយ',
            'vip' => 'បន្ទប់ VIP លំដាប់ខ្ពស់ មានទេសភាពស្អាត និងសេវាកម្មពិសេស',
        ];

        for ($i = 1; $i <= 40; $i++) {
            $type = $types[rand(0, 2)];
            $dailyPrice = $type == 'vip' ? 35 : ($type == 'deluxe' ? 25 : 15);
            $roomAmenities = $allAmenities->random(rand(3, 5))->pluck('name')->toArray();

            GuesthouseRoom::create([
                'room_number' => str_pad($i, 3, '0', STR_PAD_LEFT),
                'type' => $type,
                'bed_count' => rand(1, 2),
                'hourly_price' => $type == 'vip' ? 10 : ($type == 'deluxe' ? 7 : 5),
                'daily_price' => $dailyPrice,
                'monthly_price' => $dailyPrice * 20,
                'status' => 'available',
                'description' => $descriptionsKh[$type],
                'amenities' => $roomAmenities,
                'sort_order' => $i,
                'pos_x' => rand(50, 800),
                'pos_y' => rand(50, 500),
            ]);
        }
        $rooms = GuesthouseRoom::all();

        // 3. Guests - 40 items
        $lastNamesKh = ['សុខ', 'ចាន់', 'ហេង', 'ជា', 'ម៉ៅ', 'លី', 'ពេជ្រ', 'ស្រី', 'ទូច', 'សីហា'];
        $firstNamesKh = ['ភក្តី', 'បញ្ញា', 'សុភ័ក្រ', 'រចនា', 'សុជាតា', 'សុវណ្ណ', 'រតនា', 'មរកត', 'ធីតា', 'សេរី'];

        for ($g = 1; $g <= 40; $g++) {
            GuesthouseGuest::create([
                'full_name' => $lastNamesKh[rand(0, 9)] . ' ' . $firstNamesKh[rand(0, 9)],
                'phone' => '0' . rand(10, 99) . rand(100000, 999999),
                'id_card' => rand(100000000, 999999999),
                'nationality' => rand(0, 5) ? 'Khmer' : 'Other',
            ]);
        }
        $guests = GuesthouseGuest::all();

        // 4. Bookings & Invoicing - 40 items
        for ($b = 1; $b <= 40; $b++) {
            $guest = $guests->random();
            $room = $rooms->random();
            $status = ['active', 'completed', 'cancelled'][rand(0, 2)];
            $bookingType = rand(0, 1) ? 'hourly' : 'daily';

            $checkIn = now()->subDays(rand(1, 15))->subHours(rand(1, 10));
            $checkOut = ($status == 'completed') ? (clone $checkIn)->addDays(rand(1, 3)) : null;

            $booking = GuesthouseBooking::create([
                'guest_id' => $guest->id,
                'room_id' => $room->id,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'booking_type' => $bookingType,
                'status' => $status,
                'deposit_amount' => ($status == 'active') ? rand(10, 20) : 0,
                'expected_duration' => ($bookingType == 'daily') ? rand(1, 7) : rand(1, 12),
            ]);

            if ($status == 'active') {
                $room->update(['status' => 'occupied']);
            }

            if ($status == 'completed') {
                $days = $checkIn->diffInDays($checkOut) ?: 1;
                $amount = ($bookingType == 'daily') ? ($days * $room->daily_price) : ($days * 24 * $room->hourly_price);

                GuesthouseInvoice::create([
                    'booking_id' => $booking->id,
                    'total_days' => ($bookingType == 'daily') ? $days : 0,
                    'total_hours' => ($bookingType == 'hourly') ? ($days * 24) : 0,
                    'total_amount' => $amount,
                ]);

                GuesthousePayment::create([
                    'booking_id' => $booking->id,
                    'amount' => $amount,
                    'payment_method' => ['cash', 'aba', 'wing'][rand(0, 2)],
                    'payment_status' => 'paid',
                    'paid_at' => $checkOut,
                ]);
            }
        }
    }
}
