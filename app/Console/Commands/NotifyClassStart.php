<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Educational\Timetable\Timetable;
use App\Models\Educational\Timetable\TimeSlot;
use App\Models\Educational\Student\StudentEnrollment;
use App\Models\Educational\Curriculum\Curriculum;
use App\Jobs\SendTelegramNotification;
use App\Services\Notification\TelegramFluent;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class NotifyClassStart extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'class:notify-start {--force-test : Run a test disregarding the current exact time}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send Telegram notifications to teachers and students when a class is starting the session right now';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // 1. App timezone is UTC, so we strictly use Cambodia time +7 for local timetable matching!
        $now = Carbon::now('Asia/Phnom_Penh');
        $currentDay = $now->format('D'); // Mon, Tue...
        $currentTime = $now->format('H:i'); // 07:30
        
        $isTest = $this->option('force-test');

        if ($isTest) {
            $this->info("⚠️ TESTING MODE ACTIVATED: Taking the very first active class to test without waiting for the exact minute!");
            $timeSlots = TimeSlot::where('is_active', true)->take(1)->get();
        } else {
            $this->info("Checking for classes starting on {$currentDay} at {$currentTime} KH Time...");

            $timeSlots = TimeSlot::where('session_day', $currentDay)
                ->where('is_active', true)
                ->get()
                ->filter(function ($slot) use ($currentTime) {
                    // $slot->session_time_start returns H:i format because of the accessor
                    return $slot->session_time_start === $currentTime;
                });
        }

        if ($timeSlots->isEmpty()) {
            $this->info("No classes starting right now at {$currentTime}.");
            return;
        }

        $timeSlotIds = $timeSlots->pluck('id');

        // Get timetables for these timeslots
        $timetables = Timetable::with([
            'teacher.userInformation.user.telegramUser.telegramChat',
            'subject',
            'room',
            'timeSlot'
        ])->whereIn('time_slots_id', $timeSlotIds)->get();
        
        if ($timetables->isEmpty()) {
             $this->info("There is an active timeslot right now, but it has no Timetable entries assigned!");
             return;
        }

        $notificationsSent = 0;

        foreach ($timetables as $timetable) {
            $subjectName = $timetable->subject->name ?? 'Unknown Subject';
            $roomName = $timetable->room->name ?? 'Unknown Room';
            $timeSlot = $timetable->timeSlot;

            $testTag = $isTest ? "[TEST MESSAGE] " : "";
            $message = "🔔 <b>{$testTag}ដល់ម៉ោងរៀនហើយ (Class Starting Now)!</b>\n\n";
            $message .= "📚 មុខវិជ្ជា (Subject): {$subjectName}\n";
            $message .= "🏫 បន្ទប់ (Room): {$roomName}\n";
            $message .= "⏰ ម៉ោង (Time): {$timeSlot->session_time_start} - {$timeSlot->session_time_end}\n";

            // Notify Teacher
            $teacherTelegramChat = $timetable->teacher?->userInformation?->telegramChat;
            if ($teacherTelegramChat && $teacherTelegramChat->chat_id) {
                // Dispatch job for teacher
                \App\Jobs\SendTelegramNotificationJob::dispatch(
                    \App\Services\Notification\TelegramMessage::create('លោកគ្រូ/អ្នកគ្រូមានម៉ោងបង្រៀនចាប់ផ្តើមនៅពេលនេះ។')
                        ->chat($teacherTelegramChat->chat_id)
                        ->toArray()
                );
                
                $this->info("-> Job Dispatched for TEACHER ID: {$teacherTelegramChat->chat_id}");
                $notificationsSent++;
            }

            // Notify Students
            // Find active enrollments matching the timetable's curriculum criteria
            $matchingCurriculums = Curriculum::where('major_degree_level_id', $timetable->major_degree_level_id)
                  ->where('academic_year_id', $timetable->academic_year_id)
                  ->where('semester_id', $timetable->semester_id)
                  ->where('shift_id', $timetable->shift_id)
                  ->where('year_level', $timetable->year_level)
                  ->pluck('id');
                  
            if ($matchingCurriculums->isNotEmpty()) {
                $enrollments = StudentEnrollment::with('student.userInformation.telegramChat')
                    ->whereIn('curriculum_id', $matchingCurriculums)
                    ->get();
                    
                foreach ($enrollments as $enrollment) {
                    $studentTelegramChat = $enrollment->student?->userInformation?->telegramChat;
                    
                    if ($studentTelegramChat && $studentTelegramChat->chat_id) {
                        // Dispatch job for student
                        \App\Jobs\SendTelegramNotificationJob::dispatch(
                            \App\Services\Notification\TelegramMessage::create('អ្នកមានម៉ោងរៀនចាប់ផ្តើមនៅពេលនេះ។')
                                ->chat($studentTelegramChat->chat_id)
                                ->toArray()
                        );

                        $this->info("-> Job Dispatched for STUDENT ID: {$studentTelegramChat->chat_id}");
                        $notificationsSent++;
                    }
                }
            } else {
                 $this->info("-> No matching curriculums found for this class.");
            }
        }

        $this->info("Done! Sent {$notificationsSent} Telegram notification Jobs.");
        Log::info("NotifyClassStart command executed. Sent {$notificationsSent} notifications.");
    }
}
