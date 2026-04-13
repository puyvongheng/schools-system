<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Educational\PublicRegister\Applicant;
use App\Models\Educational\Student\Student;
use App\Jobs\SendTelegramNotification;
use App\Services\Notification\TelegramFluent;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SendMonthlyReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'report:monthly {--force-test : Run the report immediately for testing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate and send an automatic monthly report of total new users and applicants to the specified admin telegram channel.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $timezone = 'Asia/Phnom_Penh';
        $now = Carbon::now($timezone);
        $chatId = env('TELEGRAM_CHAT_ID');

        if (!$chatId) {
            $this->error('TELEGRAM_CHAT_ID is not configured in your .env file. Cannot send report.');
            return;
        }

        // We calculate statistics for the previous complete month
        $startOfMonth = $now->copy()->subMonth()->startOfMonth();
        $endOfMonth = $now->copy()->subMonth()->endOfMonth();

        $khmerMonths = [
            'January' => 'មករា',
            'February' => 'កុម្ភៈ',
            'March' => 'មីនា',
            'April' => 'មេសា',
            'May' => 'ឧសភា',
            'June' => 'មិថុនា',
            'July' => 'កក្កដា',
            'August' => 'សីហា',
            'September' => 'កញ្ញា',
            'October' => 'តុលា',
            'November' => 'វិច្ឆិកា',
            'December' => 'ធ្នូ'
        ];

        $monthNameEn = $startOfMonth->format('F');
        $monthNameKh = $khmerMonths[$monthNameEn] ?? $monthNameEn;
        $year = $startOfMonth->format('Y');

        $this->info("Generating report for {$monthNameEn} {$year} ({$startOfMonth->format('Y-m-d')} to {$endOfMonth->format('Y-m-d')})...");

        // 1. New Applicants
        $newApplicantsCount = Applicant::whereBetween('created_at', [$startOfMonth, $endOfMonth])->count();

        // 2. New Students (Actual enrolled students)
        $newStudentsCount = Student::whereBetween('created_at', [$startOfMonth, $endOfMonth])->count();

        // 3. New System Users
        $newUsersCount = User::whereBetween('created_at', [$startOfMonth, $endOfMonth])->count();

        // Prepare Message
        $testTag = $this->option('force-test') ? "[TEST] " : "";

        $message = "📊 <b>{$testTag}របាយការណ៍ប្រចាំខែ (Monthly Report)</b>\n\n";
        $message .= "🗓 <b>ខែ (Month):</b> {$monthNameKh} {$year}\n";
        $message .= "━━━━━━━━━━━━━━━━━\n";
        $message .= "👥 <b>អ្នកចុះឈ្មោះថ្មី (New Applicants):</b> {$newApplicantsCount} នាក់\n";
        $message .= "🎓 <b>សិស្សថ្មីសរុប (New Students):</b> {$newStudentsCount} នាក់\n";
        $message .= "👤 <b>អ្នកប្រើប្រាស់ប្រព័ន្ធ (New Accounts):</b> {$newUsersCount} នាក់\n";
        $message .= "━━━━━━━━━━━━━━━━━\n";
        $message .= "⏰ ចេញរបាយការណ៍: " . $now->format('d / m / Y (h:i A)');

        // Dispatch
        SendTelegramNotification::dispatch(
            TelegramFluent::make()
                ->chat($chatId)
                ->title("Monthly Analytics Report")
                ->message($message)
        );

        $this->info("Monthly report dispatched to Telegram Chat ID: {$chatId}!");
        Log::info("Monthly Telegram Report generated for {$monthNameEn} {$year}.");
    }
}
