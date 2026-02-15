<?php

namespace App\Http\Controllers\ms;

use App\Http\Controllers\Controller;
use App\Models\ms\MsConversation;
use App\Models\ms\MsMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MsMessageController extends Controller
{
    /**
     * Display the chat interface
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Get all conversations for the user with participants and last message
        $conversations = $user->conversations()
            ->with(['participants', 'lastMessage.sender'])
            ->get()
            ->map(function ($conversation) use ($user) {
                // Determine display name and avatar for private chats
                if ($conversation->type === 'private') {
                    $otherUser = $conversation->participants->where('id', '!=', $user->id)->first();
                    $conversation->display_name = $otherUser->name ?? 'Deleted User';
                    $conversation->display_avatar = $otherUser->avatar ?? null;
                } else {
                    $conversation->display_name = $conversation->name;
                }
                
                // Count unread messages
                $conversation->unread_count = $conversation->messages()
                    ->where('sender_id', '!=', $user->id)
                    ->whereDoesntHave('reads', function($q) use ($user) {
                        $q->where('user_id', $user->id);
                    })->count();

                return $conversation;
            });

        return Inertia::render('ms/Chat', [
            'initialConversations' => $conversations,
            'users' => User::where('id', '!=', $user->id)->get(['id', 'name', 'email']),
        ]);
    }

    /**
     * Get messages for a specific conversation
     */
    public function messages($id)
    {
        $conversation = MsConversation::findOrFail($id);
        
        // Ensure user is participant
        if (!$conversation->participants->contains(Auth::id())) {
            abort(403);
        }

        $messages = $conversation->messages()
            ->with(['sender', 'attachments'])
            ->oldest()
            ->get();

        // Mark as read
        foreach ($messages as $message) {
            if ($message->sender_id !== Auth::id()) {
                $message->reads()->updateOrCreate(['user_id' => Auth::id()], ['read_at' => now()]);
            }
        }

        return response()->json($messages);
    }

    /**
     * Send a new message
     */
    public function sendMessage(Request $request)
    {
        $request->validate([
            'conversation_id' => 'required|exists:ms_conversations,id',
            'message' => 'required_without:files|string',
            'files' => 'nullable|array',
        ]);

        $message = MsMessage::create([
            'conversation_id' => $request->conversation_id,
            'sender_id' => Auth::id(),
            'message' => $request->message,
            'message_type' => $request->hasFile('files') ? 'image' : 'text', // Simple logic
        ]);

        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $path = $file->store('ms/attachments', 'public');
                $message->attachments()->create([
                    'file_path' => $path,
                    'file_type' => $file->getClientOriginalExtension(),
                ]);
            }
        }

        return response()->json($message->load(['sender', 'attachments']));
    }

    /**
     * Start a new private or group conversation
     */
    public function startConversation(Request $request)
    {
        $request->validate([
            'type' => 'required|in:private,group',
            'user_ids' => 'required|array|min:1',
            'name' => 'required_if:type,group|nullable|string|max:255',
        ]);

        $user1 = Auth::id();
        $targetUserIds = $request->user_ids;
        $allUserIds = array_unique(array_merge([$user1], $targetUserIds));

        if ($request->type === 'private') {
            $user2 = $targetUserIds[0];
            // Check if private conversation already exists
            $conversation = MsConversation::where('type', 'private')
                ->whereHas('participants', function($q) use ($user1) { $q->where('user_id', $user1); })
                ->whereHas('participants', function($q) use ($user2) { $q->where('user_id', $user2); })
                ->first();

            if (!$conversation) {
                $conversation = DB::transaction(function() use ($user1, $user2) {
                    $conv = MsConversation::create([
                        'type' => 'private',
                        'created_by' => $user1
                    ]);
                    $conv->participants()->attach([$user1, $user2]);
                    return $conv;
                });
            }
        } else {
            // Group creation
            $conversation = DB::transaction(function() use ($user1, $allUserIds, $request) {
                $conv = MsConversation::create([
                    'type' => 'group',
                    'name' => $request->name,
                    'created_by' => $user1
                ]);
                $conv->participants()->attach($allUserIds);
                return $conv;
            });
        }

        return response()->json($conversation->id);
    }
}
