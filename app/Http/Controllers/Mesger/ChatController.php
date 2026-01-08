<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Events\MessageSent;

use App\Models\ChatChannel;
use App\Models\ChatParticipant;

class ChatController extends Controller
{

    // ​for testing broadcasting
    public function send(Request $request)
    {
        // Validate input
        if (!$request->text) {
            return response()->json(['error' => 'No message provided'], 422);
        }

        // Broadcast message
        event(new MessageSent($request->text));

        return response()->json([
            'status' => 'sent',
            'message' => $request->text
        ]);
    }





    public function getOrCreateChannel($userA, $userB)
    {
        // Check if channel already exists
        $existing = ChatChannel::where(function ($q) use ($userA, $userB) {
            $q->where('user_one_id', $userA)->where('user_two_id', $userB);
        })
            ->orWhere(function ($q) use ($userA, $userB) {
                $q->where('user_one_id', $userB)->where('user_two_id', $userA);
            })
            ->first();

        if ($existing) return $existing;

        // Create new channel
        $channel = ChatChannel::create([
            'user_one_id' => $userA,
            'user_two_id' => $userB,
            'channel_uuid' => Str::uuid(),
            'type' => 'private',
        ]);

        // Add participants
        ChatParticipant::create(['channel_id' => $channel->id, 'user_id' => $userA]);
        ChatParticipant::create(['channel_id' => $channel->id, 'user_id' => $userB]);

        return $channel;
    }





    public function sendMessage(Request $request)
    {
        $request->validate([
            'receiver_id' => 'required|exists:users,id',
            'message' => 'required|string',
        ]);

        $sender = auth()->id();
        $receiver = $request->receiver_id;

        // Find or create channel
        $channel = $this->getOrCreateChannel($sender, $receiver);

        // Save encrypted message
        $chat = ChatMessage::create([
            'channel_id' => $channel->id,
            'sender_id' => $sender,
            'message_encrypted' => encrypt($request->message),
        ]);

        // Broadcast realtime
        event(new MessageSent($chat));

        return response()->json([
            'status' => 'sent',
            'channel_id' => $channel->id,
            'message' => [
                'id' => $chat->id,
                'sender_id' => $chat->sender_id,
                'message' => $request->message, // plain text for UI
                'time' => $chat->created_at->toTimeString(),
            ]
        ]);
    }







}
