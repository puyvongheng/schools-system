<?php

namespace Database\Seeders\Educational;

use App\Models\Educational\Timetable\StudyShift;
use App\Models\Educational\Timetable\TimeSlot;
use Illuminate\Database\Seeder;

class TimetableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Study Shifts (វេនសិក្សា)
        $morning = StudyShift::updateOrCreate(['name' => 'វេនព្រឹក']);
        $afternoon = StudyShift::updateOrCreate(['name' => 'វេនរសៀល']);
        $evening = StudyShift::updateOrCreate(['name' => 'វេនល្ងាច']);
        $weekend = StudyShift::updateOrCreate(['name' => 'វេនចុងសប្តាហ៍']);

        $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

        // 2. Time Slots (ម៉ោងសិក្សា)

        // --- Morning Shift (វេនព្រឹក) ---
        foreach ($days as $day) {
            if ($day === 'Sat' || $day === 'Sun') {
                continue;
            }

            TimeSlot::updateOrCreate(
                ['shift_id' => $morning->id, 'session_day' => $day, 'label' => 'ម៉ោងទី ១ (ព្រឹក)'],
                ['slot_type' => 'official', 'session_time_start' => '07:30', 'session_time_end' => '08:30', 'is_active' => true]
            );

            TimeSlot::updateOrCreate(
                ['shift_id' => $morning->id, 'session_day' => $day, 'label' => 'ម៉ោងទី ២ (ព្រឹក)'],
                ['slot_type' => 'official', 'session_time_start' => '08:30', 'session_time_end' => '10:30', 'is_active' => true]
            );
            TimeSlot::updateOrCreate(
                ['shift_id' => $morning->id, 'session_day' => $day, 'label' => 'ម៉ោងទី ៣ (ព្រឹក)'],
                ['slot_type' => 'official', 'session_time_start' => '10:30', 'session_time_end' => '12:00', 'is_active' => true]
            );
        }

        // --- Afternoon Shift (វេនរសៀល) ---
        foreach ($days as $day) {
            if ($day === 'Sat' || $day === 'Sun') {
                continue;
            }
            TimeSlot::updateOrCreate(
                ['shift_id' => $afternoon->id, 'session_day' => $day, 'label' => 'ម៉ោងទី ១ (រសៀល)'],
                ['slot_type' => 'official', 'session_time_start' => '13:30', 'session_time_end' => '14:30', 'is_active' => true]
            );
            TimeSlot::updateOrCreate(
                ['shift_id' => $afternoon->id, 'session_day' => $day, 'label' => 'ម៉ោងទី ២ (រសៀល)'],
                ['slot_type' => 'official', 'session_time_start' => '14:30', 'session_time_end' => '16:30', 'is_active' => true]
            );
            TimeSlot::updateOrCreate(
                ['shift_id' => $afternoon->id, 'session_day' => $day, 'label' => 'ម៉ោងទី ៣ (រសៀល)'],
                ['slot_type' => 'official', 'session_time_start' => '16:30', 'session_time_end' => '18:00', 'is_active' => true]
            );
        }

        // --- Evening Shift (វេនល្ងាច) ---
        foreach ($days as $day) {
            if ($day === 'Sat' || $day === 'Sun') {
                continue;
            }

            TimeSlot::updateOrCreate(
                ['shift_id' => $evening->id, 'session_day' => $day, 'label' => 'ម៉ោងទី ១ (ល្ងាច)'],
                ['slot_type' => 'official', 'session_time_start' => '17:30', 'session_time_end' => '19:00', 'is_active' => true]
            );
            TimeSlot::updateOrCreate(
                ['shift_id' => $evening->id, 'session_day' => $day, 'label' => 'ម៉ោងទី ២ (ល្ងាច)'],
                ['slot_type' => 'official', 'session_time_start' => '19:00', 'session_time_end' => '20:30', 'is_active' => true]
            );

        }

        // --- Weekend Shift (វេនចុងសប្តាហ៍) ---
        foreach (['Sat', 'Sun'] as $day) {
            TimeSlot::updateOrCreate(
                ['shift_id' => $weekend->id, 'session_day' => $day, 'label' => 'ម៉ោងទី ១ (ចុងសប្តាហ៍)'],
                ['slot_type' => 'official', 'session_time_start' => '07:30', 'session_time_end' => '09:00', 'is_active' => true]
            );
            TimeSlot::updateOrCreate(
                ['shift_id' => $weekend->id, 'session_day' => $day, 'label' => 'ម៉ោងទី ២ (ចុងសប្តាហ៍)'],
                ['slot_type' => 'official', 'session_time_start' => '09:00', 'session_time_end' => '10:30', 'is_active' => true]
            );
            TimeSlot::updateOrCreate(
                ['shift_id' => $weekend->id, 'session_day' => $day, 'label' => 'ម៉ោងទី ៣ (ចុងសប្តាហ៍)'],
                ['slot_type' => 'official', 'session_time_start' => '10:30', 'session_time_end' => '12:00', 'is_active' => true]
            );
            TimeSlot::updateOrCreate(
                ['shift_id' => $weekend->id, 'session_day' => $day, 'label' => 'ម៉ោងទី ៤ (ចុងសប្តាហ៍)'],
                ['slot_type' => 'official', 'session_time_start' => '13:00', 'session_time_end' => '14:30', 'is_active' => true]
            );
            TimeSlot::updateOrCreate(
                ['shift_id' => $weekend->id, 'session_day' => $day, 'label' => 'ម៉ោងទី ៥ (ចុងសប្តាហ៍)'],
                ['slot_type' => 'official', 'session_time_start' => '14:30', 'session_time_end' => '16:00', 'is_active' => true]
            );
            TimeSlot::updateOrCreate(
                ['shift_id' => $weekend->id, 'session_day' => $day, 'label' => 'ម៉ោងទី ៦ (ចុងសប្តាហ៍)'],
                ['slot_type' => 'official', 'session_time_start' => '16:00', 'session_time_end' => '17:30', 'is_active' => true]
            );
        }
    }
}
