<?php

namespace App\Http\Controllers\Permissions;

use App\Http\Controllers\Controller;
use App\Models\UserInformation\TelegramChat;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TelegramChatController extends Controller
{
    public function index(Request $request)
    {
        $query = TelegramChat::withExists(['userInformation', 'curriculums'])
            ->with(['curriculums:id,telegram_chat_id']);

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('chat_id', 'like', "%{$search}%");
            });
        }

        $sortField = $request->input('sort_field', 'id');
        $sortOrder = $request->input('sort_order', 'desc');

        // Allow sorting on specific fields
        $allowedSorts = ['id', 'chat_id', 'title', 'type', 'is_active', 'created_at'];
        if (in_array($sortField, $allowedSorts)) {
            $query->orderBy($sortField, $sortOrder);
        } else {
            $query->orderBy('id', 'desc');
        }

        $chats = $query->paginate(15)->withQueryString();

        return Inertia::render('Permissions/TelegramChats', [
            'chats' => $chats,
            'filters' => $request->only(['search', 'type', 'sort_field', 'sort_order']),
            'types' => \App\Models\UserInformation\TelegramChatType::cases()
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'chat_id' => 'required|string|unique:telegram_chats,chat_id',
            'title' => 'required|string|max:255',
            'type' => 'required|in:person,group,supergroup,channel',
            'is_active' => 'boolean',
            'photo' => 'nullable|image|max:10240',
        ]);

        $chat = TelegramChat::create($request->except('photo'));

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('telegram_chats', 'public');
            $chat->update(['photo_url' => '/storage/' . $path]);
        }

        return redirect()->back()->with('success', 'Telegram Chat created successfully.');
    }

    public function update(Request $request, TelegramChat $telegramChat)
    {
        $validated = $request->validate([
            'chat_id' => 'required|string|unique:telegram_chats,chat_id,' . $telegramChat->id,
            'title' => 'required|string|max:255',
            'type' => 'required|in:person,group,supergroup,channel',
            'is_active' => 'boolean',
            'photo' => 'nullable|image|max:10240',
        ]);

        $telegramChat->update($request->except('photo'));

        if ($request->hasFile('photo')) {
            if ($telegramChat->photo_url && str_starts_with($telegramChat->photo_url, '/storage/')) {
                $oldPath = str_replace('/storage/', '', $telegramChat->photo_url);
                \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPath);
            }
            $path = $request->file('photo')->store('telegram_chats', 'public');
            $telegramChat->update(['photo_url' => '/storage/' . $path]);
        }

        return redirect()->back()->with('success', 'Telegram Chat updated successfully.');
    }

    public function destroy(TelegramChat $telegramChat)
    {
        $telegramChat->delete();

        return redirect()->back()->with('success', 'Telegram Chat deleted successfully.');
    }

    public function sendBulkMessage(Request $request)
    {
        $request->validate([
            'chat_ids' => 'required|array|min:1',
            'chat_ids.*' => 'required|string',
            'message' => 'nullable|string',
            'file' => 'nullable|file|max:20480',
        ]);

        if (!$request->filled('message') && !$request->hasFile('file')) {
            return response()->json(['success' => false, 'message' => 'Please provide a message or a file.'], 400);
        }

        $chatIds = $request->input('chat_ids');
        $message = $request->input('message', '');
        
        $filePath = null;
        $isImage = false;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store('telegram_temp', 'public');
            $filePath = storage_path('app/public/' . $path);
            $mimeType = $file->getMimeType();
            $isImage = str_starts_with($mimeType, 'image/');
        }

        $batchId = \Illuminate\Support\Str::uuid()->toString();

        \Illuminate\Support\Facades\Cache::put("telegram_bulk_{$batchId}_total", count($chatIds), now()->addHours(2));
        \Illuminate\Support\Facades\Cache::put("telegram_bulk_{$batchId}_sent", 0, now()->addHours(2));
        \Illuminate\Support\Facades\Cache::put("telegram_bulk_{$batchId}_failed", 0, now()->addHours(2));
        \Illuminate\Support\Facades\Cache::put("telegram_bulk_{$batchId}_failed_list", [], now()->addHours(2));

        foreach ($chatIds as $chatId) {
            \App\Jobs\SendSingleTelegramJob::dispatch($batchId, $chatId, $message, $filePath, $isImage);
        }

        return response()->json([
            'success' => true,
            'batch_id' => $batchId
        ]);
    }

    public function getBulkProgress($batchId)
    {
        $total = \Illuminate\Support\Facades\Cache::get("telegram_bulk_{$batchId}_total", 0);
        $sent = \Illuminate\Support\Facades\Cache::get("telegram_bulk_{$batchId}_sent", 0);
        $failed = \Illuminate\Support\Facades\Cache::get("telegram_bulk_{$batchId}_failed", 0);
        $failedList = \Illuminate\Support\Facades\Cache::get("telegram_bulk_{$batchId}_failed_list", []);

        return response()->json([
            'total' => (int)$total,
            'sent' => (int)$sent,
            'failed' => (int)$failed,
            'failed_list' => $failedList,
            'is_cancelled' => \Illuminate\Support\Facades\Cache::get("telegram_bulk_{$batchId}_cancelled", false)
        ]);
    }

    public function cancelBulkMessage($batchId)
    {
        \Illuminate\Support\Facades\Cache::put("telegram_bulk_{$batchId}_cancelled", true, now()->addHours(2));
        return response()->json(['success' => true]);
    }


    public function sendSingleMessage(Request $request)
    {
        $request->validate([
            'chat_id' => 'required|string',
            'message' => 'nullable|string',
            'file' => 'nullable|file|max:20480',
        ]);

        if (!$request->filled('message') && !$request->hasFile('file')) {
            return response()->json(['success' => false, 'message' => 'Please provide a message or a file.'], 400);
        }

        $chatId = $request->input('chat_id');
        $message = $request->input('message', '');
        
        $filePath = null;
        $isImage = false;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filePath = $file->path();
            $mimeType = $file->getMimeType();
            $isImage = str_starts_with($mimeType, 'image/');
        }

        try {
            if ($filePath) {
                if ($isImage) {
                    \App\Services\Notification\TelegramService::sendPhotoLocal($filePath, $message, $chatId);
                } else {
                    \App\Services\Notification\TelegramService::sendDocumentLocal($filePath, $message, $chatId);
                }
            } else {
                \App\Services\Notification\TelegramService::sendMessage($message, $chatId);
            }
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Failed to send telegram message to {$chatId}: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
