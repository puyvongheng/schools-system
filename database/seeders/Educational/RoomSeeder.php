<?php

namespace Database\Seeders\Educational;

use Illuminate\Database\Seeder;
use App\Models\Educational\Room\Room;

class RoomSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $prefixes = ['A', 'B', 'C', 'D'];
        $rooms = [];

        foreach ($prefixes as $prefix) {
            for ($i = 1; $i <= 12; $i++) {
                $rooms[] = [
                    'name' => $prefix . $i,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // Use updateOrCreate or insert to avoid duplicates if needed
        foreach ($rooms as $room) {
            Room::updateOrCreate(['name' => $room['name']], $room);
        }
    }
}
