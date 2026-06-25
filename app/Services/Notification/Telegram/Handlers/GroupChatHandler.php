<?php

namespace App\Services\Notification\Telegram\Handlers;

use App\Models\Educational\Curriculum\Curriculum;
use App\Services\Notification\TelegramService;

class GroupChatHandler
{
    public function handleCommand($chatId, $text)
    {
        // Fix: Use whereHas to match the TelegramChat's chat_id string, not the local foreign key ID.
        $curriculum = Curriculum::whereHas('telegramChat', function ($q) use ($chatId) {
            $q->where('chat_id', (string) $chatId);
        })->first();

        if ($curriculum && ($text === '/start' || str_starts_with($text, '/start@'))) {
            $this->showGroupMenu($chatId, $curriculum);
        }
    }

    public function handleCallback($chatId, $messageId, $data, $callbackId)
    {
        $parts = explode('_', $data);
        $action = $parts[1] ?? '';
        $curriculumId = end($parts);

        $curriculum = Curriculum::with(['academicYear', 'semester', 'studyShift', 'majorDegreeLevel.major'])->find($curriculumId);

        if (! $curriculum) {
            TelegramService::answerCallbackQuery($callbackId, 'រកមិនឃើញថ្នាក់នេះទេ។');

            return;
        }

        if ($action == 'details') {
            $msg = "🏫 <b>ព័ត៌មានថ្នាក់ (Class Details)</b>\n";
            $msg .= "• <b>ID:</b> {$curriculum->id}\n";
            $msg .= "• <b>ឈ្មោះ:</b> {$curriculum->name}\n";
            $msg .= '• <b>ឆ្នាំសិក្សា:</b> '.($curriculum->academicYear->name ?? 'N/A')."\n";
            $msg .= '• <b>ឆមាស:</b> '.($curriculum->semester->name ?? 'N/A')."\n";
            $msg .= '• <b>វេន:</b> '.($curriculum->studyShift->name ?? 'N/A')."\n";
            $msg .= "• <b>ឆ្នាំទី:</b> {$curriculum->year_level}\n";
            $msg .= '• <b>ជំនាញ:</b> '.($curriculum->majorDegreeLevel->major->name ?? 'N/A')."\n";

            TelegramService::sendMessage($msg, $chatId);
            TelegramService::answerCallbackQuery($callbackId);
        } elseif ($action == 'students') {
            $total = $curriculum->enrollments()->count();
            $msg = "👥 <b>ចំនួនសិស្សសរុបក្នុងថ្នាក់នេះ៖</b> {$total} នាក់";
            TelegramService::sendMessage($msg, $chatId);
            TelegramService::answerCallbackQuery($callbackId);
        } elseif ($action == 'teachers') {
            $subjects = $curriculum->subjects()->withPivot('teacher_id')->get();
            if ($subjects->isEmpty()) {
                TelegramService::sendMessage('📭 មិនទាន់មានគ្រូបង្រៀនមុខវិជ្ជានៅឡើយទេ។', $chatId);
            } else {
                $msg = "📋 <b>បញ្ជីគ្រូបង្រៀន និងមុខវិជ្ជា៖</b>\n\n";
                foreach ($subjects as $subject) {
                    $teacher = \App\Models\Educational\Teacher\Teacher::with('userInformation')->find($subject->pivot->teacher_id);
                    $teacherName = $teacher ? ($teacher->userInformation->full_name ?? $teacher->code) : 'មិនទាន់កំណត់';
                    $msg .= "• 📖 <b>{$subject->name}</b>\n";
                    $msg .= "  👨‍🏫 បង្រៀនដោយ៖ {$teacherName}\n\n";
                }
                TelegramService::sendMessage($msg, $chatId);
            }
            TelegramService::answerCallbackQuery($callbackId);
        } elseif ($action == 'missing') {
            // Find active evaluation form
            $form = \App\Models\Educational\Evaluation\EvaluationForm::where('academic_year_id', $curriculum->academic_year_id)
                ->where('is_active', true)->first();

            if (! $form) {
                TelegramService::sendMessage('⚠️ មិនមានទម្រង់វាយតម្លៃដែលកំពុងបើកដំណើរការទេ។', $chatId);
                TelegramService::answerCallbackQuery($callbackId);

                return;
            }

            // Get teachers for this curriculum
            $teacherIds = $curriculum->subjects()->pluck('curriculum_subjects.teacher_id')->filter()->unique();

            if ($teacherIds->isEmpty()) {
                TelegramService::sendMessage('⚠️ មិនទាន់មានគ្រូបង្រៀនសម្រាប់ថ្នាក់នេះទេ។', $chatId);
                TelegramService::answerCallbackQuery($callbackId);

                return;
            }

            // Get all students
            $enrollments = $curriculum->enrollments()->with('student.userInformation', 'student.userInformation.user')->get();
            $missingStudents = [];

            foreach ($enrollments as $enrollment) {
                $student = $enrollment->student;
                $userId = $student->userInformation->user_id ?? null;

                if (! $userId) {
                    continue;
                }

                $identifier = $userId; // Using user_id as identifier since they log in to evaluate
                $hasEvaluatedAll = true;

                foreach ($teacherIds as $teacherId) {
                    $hash = \App\Models\Educational\Evaluation\Evaluation::generate_hash($identifier, $teacherId, $form->id, $curriculum->academic_year_id);
                    $exists = \App\Models\Educational\Evaluation\Evaluation::where('hashed_student_token', $hash)->exists();

                    if (! $exists) {
                        $hasEvaluatedAll = false;
                        break;
                    }
                }

                if (! $hasEvaluatedAll) {
                    $missingStudents[] = $student->userInformation->full_name ?? $student->code;
                }
            }

            if (empty($missingStudents)) {
                TelegramService::sendMessage('✅ សិស្សទាំងអស់បានវាយតម្លៃរួចរាល់!', $chatId);
            } else {
                $msg = '❌ <b>បញ្ជីឈ្មោះសិស្សមិនទាន់បានវាយតម្លៃសរុប '.count($missingStudents)." នាក់៖</b>\n\n";
                foreach ($missingStudents as $index => $name) {
                    $msg .= ($index + 1).". {$name}\n";
                }
                TelegramService::sendMessage($msg, $chatId);
            }
            TelegramService::answerCallbackQuery($callbackId);
        }
    }

    protected function showGroupMenu($chatId, $curriculum)
    {
        $text = "🏫 <b>សូមស្វាគមន៍មកកាន់ថ្នាក់៖ {$curriculum->name}</b>\n\nសូមជ្រើសរើសជម្រើសខាងក្រោម៖";
        $buttons = [
            [
                ['text' => '🏫 ព័ត៌មានថ្នាក់ (Class Details)', 'callback_data' => "grp_details_{$curriculum->id}"],
                ['text' => '👥 សិស្សសរុប (Total Students)', 'callback_data' => "grp_students_{$curriculum->id}"],
            ],
            [
                ['text' => '📋 គ្រូបង្រៀន (Teacher Subjects)', 'callback_data' => "grp_teachers_{$curriculum->id}"],
                ['text' => '❌ សិស្សមិនទាន់វាយតម្លៃ', 'callback_data' => "grp_missing_{$curriculum->id}"],
            ],
            [
                ['text' => '📝 វាយតម្លៃគ្រូ (Evaluate Teachers)', 'url' => url('/evaluation/f/'.base64_encode($curriculum->id))],
            ],
        ];

        TelegramService::sendMessage($text, $chatId, [
            'reply_markup' => json_encode([
                'inline_keyboard' => $buttons,
            ]),
        ]);
    }
}
