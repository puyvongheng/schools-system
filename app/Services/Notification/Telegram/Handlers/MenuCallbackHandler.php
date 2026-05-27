<?php

namespace App\Services\Notification\Telegram\Handlers;

use App\Services\Notification\TelegramService;
use App\Models\UserInformation\UserInformation;
use App\Models\User;
use App\Models\Educational\Leave\StudentLeaveRequest;
use App\Models\Educational\Leave\LeaveApproval;
use App\Models\Content\Announcement;
use App\Models\Educational\Timetable\Timetable;
use Illuminate\Support\Facades\Http;

class MenuCallbackHandler
{
    public function handleCallback($callbackQuery, $chatId, $messageId, $data)
    {
        // Auto-remove/Delete message when clicked
        if (!str_starts_with($data, 'test_') && !str_contains($data, '_leave_') && !str_starts_with($data, 'grp_')) {
            TelegramService::deleteMessage($chatId, $messageId);
        } else {
            TelegramService::editButtons($chatId, $messageId, []);
        }

        if ($data == 'menu_profile') {
            $info = $this->getTelegramUserInfo($chatId);
            $fullProfileUrl = url('/profile');

            TelegramService::sendMessage($info, $chatId, [
                'reply_markup' => json_encode([
                    'inline_keyboard' => [
                        [
                            ['text' => '🔗 មើលព័ត៌មានលម្អិត (Full Profile)', 'url' => $fullProfileUrl]
                        ]
                    ]
                ])
            ]);
            TelegramService::answerCallbackQuery($callbackQuery['id']);
            return;
        }

        if ($data == 'menu_timetable') {
            $userInfo = UserInformation::whereHas('telegramChat', function ($q) use ($chatId) {
                $q->where('chat_id', (string)$chatId);
            })->first();
            if (!$userInfo || !$userInfo->user_id) {
                TelegramService::sendMessage("❌ អ្នកមិនទាន់បានភ្ជាប់គណនីជាមួយប្រព័ន្ធនៅឡើយទេ។", $chatId);
                TelegramService::answerCallbackQuery($callbackQuery['id']);
                return;
            }

            $user = User::find($userInfo->user_id);
            if (!$user) {
                TelegramService::sendMessage("❌ រកមិនឃើញគណនីអ្នកប្រើប្រាស់។", $chatId);
                TelegramService::answerCallbackQuery($callbackQuery['id']);
                return;
            }

            $timetableUrl = "";
            $filters = [];

            if ($user->hasRole('Student')) {
                $student = $user->student;
                if ($student && $student->latestEnrollment && $student->latestEnrollment->curriculum) {
                    $curr = $student->latestEnrollment->curriculum;
                    $filters = [
                        'academic_years_id' => $curr->academic_year_id,
                        'generation_id' => $curr->generation_id,
                        'major_degree_level_id' => $curr->major_degree_level_id,
                        'semester_id' => $curr->semester_id,
                        'shift_id' => $curr->shift_id,
                        'year_level' => $curr->year_level,
                    ];
                    $timetableUrl = url("/timetables/export/pdf?" . http_build_query($filters));
                }
            } elseif ($user->hasRole('Teacher')) {
                $teacher = $user->teacher;
                if ($teacher) {
                    $filters = ['teacher_id' => $teacher->id];
                    $timetableUrl = url("/teachers/export/pdf?teacher_id={$teacher->id}");
                }
            }

            if ($timetableUrl) {
                $timetableText = $this->getTimetableText($filters);
                TelegramService::sendMessage($timetableText, $chatId);

                $msg = "📄 <b>ទាញយកកាលវិភាគពេញលេញ (PDF)</b>\n\nលោកអ្នកក៏អាចទាញយក ឬមើលតាមរយៈវេបសាយបានផងដែរ៖";
                TelegramService::sendMessage($msg, $chatId, [
                    'reply_markup' => json_encode([
                        'inline_keyboard' => [
                            [['text' => '📄 ទាញយក PDF', 'url' => $timetableUrl]],
                            [['text' => '🌐 មើលតាមរយៈវេបសាយ', 'url' => url('/dashboard')]]
                        ]
                    ])
                ]);
            } else {
                TelegramService::sendMessage("⚠️ មិនទាន់មានកាលវិភាគសម្រាប់លោកអ្នកនៅឡើយទេ។", $chatId);
            }

            TelegramService::answerCallbackQuery($callbackQuery['id']);
            return;
        }

        if ($data == 'menu_info') {
            TelegramService::sendMessage($this->getTelegramUserInfo($chatId), $chatId);
            TelegramService::answerCallbackQuery($callbackQuery['id']);
            return;
        }

        if ($data == 'menu_chat_id') {
            $msg = "🔑 Chat ID របស់អ្នកគឺ៖\n<code>{$chatId}</code>\n\n" .
                "<i>(សូមចុចលើលេខខាងលើដើម្បីចម្លងទុក)</i>";
            TelegramService::sendMessage($msg, $chatId);
            TelegramService::answerCallbackQuery($callbackQuery['id']);
            return;
        }

        if ($data == 'menu_pdf') {
            TelegramService::sendMessage("⏳ កំពុងទាញយកឯកសារ PDF រង់ចាំបន្តិច...", $chatId);
            try {
                $pdfUrl = url("/timetables/export/pdf?academic_years_id=6&generation_id=4&major_degree_level_id=1&semester_id=6&shift_id=1&year_level=4");
                $response = Http::timeout(30)->get($pdfUrl);

                if ($response->successful()) {
                    $tempFile = storage_path('app/public/timetable_' . uniqid() . '.pdf');
                    file_put_contents($tempFile, $response->body());
                    TelegramService::sendFile($tempFile, "📄 កាលវិភាគរបស់អ្នក / Your Timetable", $chatId);
                    @unlink($tempFile);
                } else {
                    TelegramService::sendMessage("⚠️ បរាជ័យក្នុងការបង្កើតឯកសារ PDF។ (Status: {$response->status()})", $chatId);
                }
            } catch (\Exception $e) {
                TelegramService::sendMessage("⚠️ មានបញ្ហាក្នុងការទាញយក PDF៖ " . $e->getMessage(), $chatId);
            }

            TelegramService::answerCallbackQuery($callbackQuery['id']);
            return;
        }

        if ($data == 'menu_announcement') {
            $announcements = Announcement::active()
                ->latest('publish_date')
                ->take(3)
                ->get();

            if ($announcements->isEmpty()) {
                TelegramService::sendMessage("📭 មិនមានការប្រកាសថ្មីៗនៅឡើយទេ។", $chatId);
            } else {
                foreach ($announcements as $ann) {
                    $msg = "📢 <b>{$ann->title}</b>\n";
                    $msg .= "📅 {$ann->publish_date->format('d-M-Y')}\n\n";
                    $msg .= strip_tags($ann->content);

                    if ($ann->image) {
                        if (filter_var($ann->image, FILTER_VALIDATE_URL)) {
                            TelegramService::sendPhoto($ann->image, $msg, $chatId);
                        } else {
                            $localPath = storage_path('app/public/' . $ann->image);
                            if (file_exists($localPath)) {
                                TelegramService::sendPhotoLocal($localPath, $msg, $chatId);
                            } else {
                                TelegramService::sendMessage($msg, $chatId);
                            }
                        }
                    } else {
                        TelegramService::sendMessage($msg, $chatId);
                    }
                }
            }
            TelegramService::answerCallbackQuery($callbackQuery['id']);
            return;
        }

        if ($data == 'menu_dashboard') {
            $totalUsers = User::count();
            $dashText = "📊 <b>Admin Dashboard Summary</b>\n\n";
            $dashText .= "👥 <b>សរុបអ្នកប្រើប្រាស់៖</b> {$totalUsers} នាក់\n";
            TelegramService::sendMessage($dashText, $chatId);
            TelegramService::answerCallbackQuery($callbackQuery['id']);
            return;
        }

        if ($data == 'test_send') {
            TelegramService::sendMessage("This is a NEW message sent at " . now()->toDateTimeString(), $chatId);
            TelegramService::answerCallbackQuery($callbackQuery['id'], "Message Sent!");
            return;
        }

        if ($data == 'test_edit') {
            TelegramService::editMessageText($chatId, $messageId, "✅ <b>Message Edited!</b>\nUpdated at: " . now()->toDateTimeString(), [
                'reply_markup' => json_encode([
                    'inline_keyboard' => [
                        [
                            ['text' => '🔙 Back', 'callback_data' => 'test_reset'],
                            ['text' => '❌ Delete Now', 'callback_data' => 'test_delete']
                        ]
                    ]
                ])
            ]);
            TelegramService::answerCallbackQuery($callbackQuery['id'], "Message Edited!");
            return;
        }

        if ($data == 'test_reset') {
            TelegramService::editMessageText($chatId, $messageId, "Welcome! Click a button to test:", [
                'reply_markup' => json_encode([
                    'inline_keyboard' => [
                        [
                            ['text' => '📤 Send New', 'callback_data' => 'test_send'],
                            ['text' => '✏️ Edit Me', 'callback_data' => 'test_edit']
                        ],
                        [
                            ['text' => '❌ Delete Me', 'callback_data' => 'test_delete']
                        ]
                    ]
                ])
            ]);
            return;
        }

        if (str_starts_with($data, 'test_delete')) {
            TelegramService::deleteMessage($chatId, $messageId);
            TelegramService::answerCallbackQuery($callbackQuery['id'], "Message Deleted!");
            return;
        }

        // --- Student Leave Request Approval Handler ---
        if (str_starts_with($data, 'approve_leave_') || str_starts_with($data, 'reject_leave_')) {
            $isApprove = str_starts_with($data, 'approve_leave_');
            $leaveId = $isApprove ? str_replace('approve_leave_', '', $data) : str_replace('reject_leave_', '', $data);
            $status = $isApprove ? 'approved' : 'rejected';
            $statusText = $isApprove ? '✅ យល់ព្រម' : '❌ បដិសេធ';

            $leaveRequest = StudentLeaveRequest::find($leaveId);

            if (!$leaveRequest) {
                TelegramService::answerCallbackQuery($callbackQuery['id'], "រកមិនឃើញពាក្យសុំច្បាប់នេះទេ!");
                return;
            }

            if ($leaveRequest->status !== 'pending') {
                TelegramService::answerCallbackQuery($callbackQuery['id'], "ពាក្យសុំច្បាប់នេះត្រូវបានពិនិត្យរួចរាល់ហើយ!");
                return;
            }

            $userInfo = UserInformation::whereHas('telegramChat', function ($q) use ($chatId) {
                $q->where('chat_id', (string)$chatId);
            })->first();
            $approverId = $userInfo ? $userInfo->user_id : null;

            $leaveRequest->update(['status' => $status]);

            LeaveApproval::create([
                'leave_request_id' => $leaveRequest->id,
                'approver_id' => $approverId,
                'status' => $status,
                'comment' => 'ពិនិត្យតាមរយៈ Telegram',
                'is_final' => true,
            ]);

            $originalText = $callbackQuery['message']['text'] ?? '';
            $newText = "<b>[បានពិនិត្យរួចរាល់ - {$statusText}]</b>\n\n" . $originalText;

            TelegramService::editMessageText($chatId, $messageId, $newText, [
                'reply_markup' => json_encode(['inline_keyboard' => []])
            ]);

            TelegramService::answerCallbackQuery($callbackQuery['id'], "បានរក្សាទុក៖ " . $status);
            return;
        }
    }

    public function getTelegramUserInfo($chatId)
    {
        $userInfo = UserInformation::whereHas('telegramChat', function ($q) use ($chatId) {
            $q->where('chat_id', (string)$chatId);
        })->first();
        if ($userInfo && $userInfo->user_id) {
            $user = User::find($userInfo->user_id);
            if (!$user)
                return "❌ រកមិនឃើញគណនីអ្នកប្រើប្រាស់។";

            $infoText = "👤 <b>ព័ត៌មានគណនីរបស់អ្នក</b>\n\n";
            $infoText .= "• <b>ឈ្មោះ៖</b> {$user->name}\n";
            $infoText .= "• <b>អ៊ីមែល៖</b> {$user->email}\n";
            if ($userInfo->telegramChat) {
                $infoText .= "• <b>Telegram Chat ID៖</b> <code>{$userInfo->telegramChat->chat_id}</code>\n";
            }

            // Role identification
            $roles = $user->getRoleNames();
            if ($roles->isNotEmpty()) {
                $infoText .= "• <b>តួនាទី (Roles)៖</b> " . $roles->implode(', ') . "\n";
            }

            if ($user->hasRole('Teacher')) {
                $teacher = $user->teacher;
                if ($teacher) {
                    $infoText .= "• <b>អត្តលេខគ្រូ៖</b> <code>{$teacher->code}</code>\n";
                    $infoText .= "• <b>មុខតំណែង៖</b> " . ($teacher->position ?: 'មិនកំណត់') . "\n";
                }
            } 
            
            if ($user->hasRole('Student')) {
                $student = $user->student;
                if ($student) {
                    $infoText .= "• <b>អត្តលេខសិស្ស៖</b> <code>{$student->code}</code>\n";
                    if ($student->latestEnrollment && $student->latestEnrollment->curriculum) {
                        $curr = $student->latestEnrollment->curriculum;
                        $infoText .= "• <b>ថ្នាក់សិក្សា៖</b> " . ($curr->majorDegreeLevel?->major?->name ?: 'N/A') . " (ឆ្នាំទី {$curr->year_level})\n";
                    }
                }
            }

            return $infoText;
        }
        return "❌ អ្នកមិនទាន់បានភ្ជាប់គណនីជាមួយប្រព័ន្ធនៅឡើយទេ។";
    }

    protected function getTimetableText($filters)
    {
        $timetables = Timetable::filter($filters)
            ->with(['subject', 'room', 'timeSlot', 'teacher.userInformation', 'majorDegreeLevel.major'])
            ->get();

        if ($timetables->isEmpty()) {
            return "📭 មិនទាន់មានកាលវិភាគសម្រាប់លោកអ្នកនៅឡើយទេ។";
        }

        $grouped = $timetables->groupBy(fn($item) => $item->timeSlot->session_day ?? 'N/A')
            ->map(fn($day) => $day->sortBy(fn($item) => $item->timeSlot->session_time_start));

        $daysMap = [
            'Monday' => 'ច័ន្ទ',
            'Tuesday' => 'អង្គារ',
            'Wednesday' => 'ពុធ',
            'Thursday' => 'ព្រហស្បតិ៍',
            'Friday' => 'សុក្រ',
            'Saturday' => 'សៅរ៍',
            'Sunday' => 'អាទិត្យ',
        ];

        $text = "📅 <b>កាលវិភាគសិក្សារបស់លោកអ្នក</b>\n";
        $text .= "--------------------------------\n\n";

        foreach ($grouped as $day => $sessions) {
            $khDay = $daysMap[$day] ?? $day;
            $text .= "🗓 <b>ថ្ងៃ {$khDay}</b>\n";
            foreach ($sessions as $session) {
                $time = $session->timeSlot ? "{$session->timeSlot->session_time_start} - {$session->timeSlot->session_time_end}" : "N/A";
                $subject = $session->subject->name ?? 'N/A';
                $room = $session->room->name ?? 'N/A';
                $teacher = $session->teacher ? ($session->teacher->userInformation->full_name ?? $session->teacher->code) : 'N/A';

                $text .= "• <code>{$time}</code>\n";
                $text .= "  📖 <b>{$subject}</b>\n";
                $text .= "  📍 បន្ទប់: <code>{$room}</code>";

                if (isset($filters['teacher_id'])) {
                    $major = $session->majorDegreeLevel->major->name ?? 'N/A';
                    $text .= " | 🎓 ជំនាញ: {$major}";
                } else {
                    $text .= " | 👤 គ្រូ: {$teacher}";
                }
                $text .= "\n\n";
            }
            $text .= "--------------------------------\n";
        }

        return $text;
    }
}
