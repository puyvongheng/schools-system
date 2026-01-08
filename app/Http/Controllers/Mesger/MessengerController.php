<?php

namespace App\Http\Controllers\Mesger;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Mesger\ChatChannel;
use App\Models\Mesger\ChatParticipant;
use App\Models\Mesger\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Events\ChatMessageEvent;
use Carbon\Carbon;
use DB;
use App\Events\MessageSeenEvent;
use App\Models\Mesger\ChatMessageSeen;


class MessengerController extends Controller
{
    /** Show messenger page */
    public function index()
    {
        $me = auth()->id();

        // Load all users + userInformation correctly
        $users = User::where('id', '!=', $me)
            ->with('userInformation',
            )
            ->get()
            ->map(function ($u) use ($me) {

            
                // name & avatar
                $u->name = $u->userInformation
                    ? trim(($u->userInformation->first_name ?? '') . '' . ($u->userInformation->last_name ?? ''))
                    : $u->email;

                $u->avatar = $u->userInformation?->avatar
                    ? asset('storage/' . $u->userInformation->avatar)
                    : asset('/default.png');



                // online activity------------------------------
                $session = DB::table('sessions')
                    ->where('user_id', $u->id)
                    ->orderBy('last_activity', 'desc')
                    ->first();


                if ($session) {
                    $lastActive = Carbon::createFromTimestamp($session->last_activity);
                    $u->online = now()->diffInSeconds($lastActive) <= 90;
                    $u->last_active = $u->online ? "Online" : "Last seen " . $lastActive->diffForHumans();

                } else {
                    $u->online = false;
                    $u->last_active = "Offline";
                }
                // online activity------------------------------





                // find channel
                $channel = ChatChannel::where('type', 'private')
                        ->whereHas('participants', fn($q) => $q->where('user_id', $me))
                        ->whereHas('participants', fn($q) => $q->where('user_id', $u->id))
                        ->first();


                // unread count
                $u->unread = $channel
                    ? ChatMessage::where('channel_id', $channel->id)
                    ->where('sender_id', $u->id)
                    ->where('is_read', 0)
                    ->count()
                    : 0;



                // ✅ last message
                $lastMsg = $channel
                    ? ChatMessage::where('channel_id', $channel->id)
                    ->latest()
                    ->first()
                    : null;


                $u->last_message = $lastMsg?->message_plain ?? "No messages yet";

                $u->last_message_time = $lastMsg
                    ? $lastMsg->created_at->diffForHumans()
                    : "";

                return $u;
            })

                    // 🔥 SORT USERS BY LAST MESSAGE DATE
        ->sortByDesc(function ($u) {
            return $u->last_message_time ? strtotime($u->last_message_time) : 0;
        })
        ->values();


        // GROUPS
        // GROUPS
        $groups = ChatChannel::where('type', 'group')
            ->withCount('participants')
            ->with(['participants.user.userInformation'])   // load users + avatar
            ->get()
            ->map(function ($g) use ($me) {

                // last message
                $lastMsg = $g->messages()->latest()->first();

                $g->last_message = $lastMsg->message_plain ?? null;
                $g->last_message_time = $lastMsg
                    ? $lastMsg->created_at->diffForHumans()
                    : null;

                $g->last_message_sender = $lastMsg && $lastMsg->sender
                    ? $lastMsg->sender->name
                    : null;

                // unread
                $g->unread = $g->messages()
                    ->where('sender_id', '!=', $me)
                    ->where('is_read', 0)
                    ->count();

                // ✅ LAST 3 MEMBERS FOR AVATAR GROUP
                $g->members = $g->participants
                    ->take(3) 
                    ->map(function ($p) {
                        $user = $p->user;
                        return [
                            'id'     => $user->id,
                            'name'   => trim(($user->userInformation->first_name ?? '') . ' ' . ($user->userInformation->last_name ?? '')),
                            'avatar' => $user->userInformation?->avatar ? asset('storage/' . $user->userInformation->avatar) : asset('/default.png'),
                        ];
                    });

                return $g;
            })        // 🔥 SORT GROUPS BY LAST MESSAGE DATE
            ->sortByDesc(function ($g) {
                return $g->last_message_time ? strtotime($g->last_message_time) : 0;
            })
            ->values();


        return inertia('Mesger/Index', [
            'users'    => $users,
            'groups'   => $groups,
            'authUser' => $me,
        ]);
    }


    public function openChat($userId)
    {
        $me = auth()->id();

        $channel = ChatChannel::where('type', 'private')
            ->whereHas('participants', fn($q) => $q->where('user_id', $me))
            ->whereHas('participants', fn($q) => $q->where('user_id', $userId))
            ->first();

        if (!$channel) {
            $channel = ChatChannel::create([
                'type' => 'private',
                'channel_uuid' => Str::uuid(),
                'created_by' => $me,
            ]);

            ChatParticipant::insert([
                ['channel_id' => $channel->id, 'user_id' => $me, 'role' => 'owner'],
                ['channel_id' => $channel->id, 'user_id' => $userId, 'role' => 'member'],
            ]);
        }

        // Mark as seen
        ChatMessage::where('channel_id', $channel->id)
            ->where('sender_id', $userId)
            ->where('is_read', 0)
            ->update([
                'is_read' => 1,
                'read_at' => now(),
            ]);

        // 🔥 broadcast seen event
        broadcast(new MessageSeenEvent($channel, $me))->toOthers();

        return response()->json([
            'channel' => $channel,
            'messages' => ChatMessage::where('channel_id', $channel->id)->get(),
        ]);
    }
    public function openGroup($id)
    {
        $me = auth()->id();

        // Load channel + participants safely
        $channel = ChatChannel::with('participants.user.userInformation')
            ->findOrFail($id);

        /* -------------------------------------------------
        MARK UNREAD MESSAGES AS READ + ADD SEEN ENTRIES
    -------------------------------------------------- */
        $unread = ChatMessage::where('channel_id', $channel->id)
            ->where('sender_id', '!=', $me)
            ->get();

        foreach ($unread as $msg) {

            // update main read flag
            if (!$msg->is_read) {
                $msg->update([
                    'is_read' => 1,
                    'read_at' => now(),
                ]);
            }

            // store seen entry
            ChatMessageSeen::firstOrCreate(
                [
                    'message_id' => $msg->id,
                    'user_id'    => $me,
                ],
                [
                    'seen_at' => now()
                ]
            );
        }

        // broadcast seen
        broadcast(new MessageSeenEvent($channel, $me))->toOthers();


        /* -------------------------------------------------
        LOAD MESSAGES + SENDER + SEEN LIST
    -------------------------------------------------- */
        $messages = ChatMessage::where('channel_id', $channel->id)
            ->with([
                'sender.userInformation',
                'seenUsers.user.userInformation'
            ])
            ->orderBy('id')
            ->get()
            ->map(function ($m) {

                /* --------- SENDER INFO --------- */
                $sender = $m->sender;

                $senderName = trim(
                    ($sender->userInformation?->first_name ?? '') . ' ' .
                        ($sender->userInformation?->last_name ?? '')
                );

                if (!$senderName) {
                    $senderName = $sender->name ?? $sender->email ?? "Unknown 243";
                }

                $senderAvatar = $sender->userInformation?->avatar
                    ? asset('storage/' . $sender->userInformation->avatar)
                    : asset('/default.png');


                /* --------- SEEN LIST --------- */
                $seenUsers = $m->seenUsers->map(function ($seen) {

                    $u = $seen->user;

                    $name = trim(
                        ($u->userInformation?->first_name ?? '') . ' ' .
                            ($u->userInformation?->last_name ?? '')
                    );

                    if (!$name) {
                        $name = $u->name ?? $u->email ?? 'Unknown  open gorup 262';
                    }

                    return [
                        'id'     => $u->id,
                        'name'   => $name,
                        'avatar' => $u->userInformation?->avatar
                            ? asset('storage/' . $u->userInformation->avatar)
                            : asset('/default.png'),
                    ];
                });


                /* --------- FINAL FORMAT --------- */
                return [
                    'id'            => $m->id,
                    'channel_id'    => $m->channel_id,
                    'sender_id'     => $m->sender_id,
                    'message_plain' => $m->message_plain,
                    'message_type'  => $m->message_type,
                    'is_read'       => $m->is_read,
                    'read_at'       => $m->read_at,
                    'created_at'    => $m->created_at,

             

                    'seen_list'     => $seenUsers,
                ];
            });


        /* -------------------------------------------------
        RETURN TO FRONTEND
    -------------------------------------------------- */
        return response()->json([
            'channel'  => $channel,
            'messages' => $messages,
        ]);
    }



    /** Send message */
    /** Send message */
    /** Send message */
    public function sendMessage(Request $req)
    {
        
        $msg = ChatMessage::create([
            'channel_id'    => $req->channel_id,
            'sender_id'     => auth()->id(),
            'message_plain' => $req->message,
            'is_read'       => 0,
            'message_type'  => 'text',
        ]);



        // Normal chat broadcast to chat room
        broadcast(new ChatMessageEvent($msg))->toOthers();

        // ===== UNREAD EVENT to all receivers =====
        $channel = ChatChannel::find($req->channel_id);

        $receivers = $channel->participants()
            ->where('user_id', '!=', auth()->id())
            ->pluck('user_id');

        foreach ($receivers as $r) {
            broadcast(new \App\Events\UserUnreadEvent($msg, $r, $channel));
        }

        return response()->json($msg);
    }









    public function editMessage(Request $req)
    {
        $req->validate([
            'id' => 'required',
            'message' => 'required'
        ]);

        $msg = ChatMessage::findOrFail($req->id);

        if ($msg->sender_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $msg->message_plain = $req->message;
        $msg->is_edited = true;
        $msg->save();

        broadcast(new ChatMessageEvent($msg))->toOthers();

        return response()->json($msg);
    }


    public function renameGroup(Request $req)
    {
        $req->validate([
            'id' => 'required',
            'name' => 'required'
        ]);

        $group = ChatChannel::findOrFail($req->id);

        if ($group->created_by !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $group->name = $req->name;
        $group->save();

        return response()->json(['success' => true, 'group' => $group]);
    }

    public function leaveGroup(Request $req)
    {
        ChatParticipant::where('channel_id', $req->id)
            ->where('user_id', auth()->id())
            ->delete();

        return response()->json(['success' => true]);
    }

    public function deleteGroup(Request $req)
    {
        $group = ChatChannel::findOrFail($req->id);

        if ($group->created_by !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $group->messages()->delete();
        $group->participants()->delete();
        $group->delete();

        return response()->json(['success' => true]);
    }


    public function removeMember(Request $req)
    {
        $group = ChatChannel::findOrFail($req->channel_id);

        if ($group->created_by !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        ChatParticipant::where('channel_id', $req->channel_id)
            ->where('user_id', $req->user_id)
            ->delete();

        return response()->json(['success' => true]);
    }
}
