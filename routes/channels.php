<?php
use Illuminate\Support\Facades\Broadcast;
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
Broadcast::channel('user.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

/** PRIVATE CHAT CHANNEL */
Broadcast::channel('chat.private.{uuid}', function ($user, $uuid) {
    return \App\Models\Mesger\ChatChannel::where('channel_uuid', $uuid)
        ->where('type', 'private')
        ->whereHas('participants', fn($q) => $q->where('user_id', $user->id))
        ->exists();
});


/** GROUP CHAT CHANNEL */
Broadcast::channel('chat.group.{uuid}', function ($user, $uuid) {
    return \App\Models\Mesger\ChatChannel::where('channel_uuid', $uuid)
        ->where('type', 'group')
        ->whereHas('participants', fn($q) => $q->where('user_id', $user->id))
        ->exists();
});


Broadcast::channel('notification.user.{id}', function ($user, $id) {
    return (int)$user->id === (int)$id;
});

/** GLOBAL ONLINE STATUS CHANNEL */
Broadcast::channel('presence.online', function ($user) {
    return [
        'id' => (int) $user->id,
        'name' => (string) ($user->userInformation?->full_name ?? $user->name),
    ];
});

/** COLLABORATION / PRESENCE CHANNEL */
Broadcast::channel('presence.collaboration.{slug}', function ($user, $slug) {
    try {
        // Only authorized staff/admins can collaborate
        if ($user->hasAnyRole(['Admin', 'Super-Admin', 'Staff', 'Teacher'])) {
            $name = $user->userInformation?->full_name ?? $user->name;
            return [
                'id' => (int) $user->id,
                'name' => (string) $name,
                'avatar' => $user->userInformation?->avatar ? asset('storage/' . $user->userInformation->avatar) : null,
                'color' => '#' . substr(md5($user->id), 0, 6),
                'initials' => mb_strtoupper(mb_substr((string)$name, 0, 1))
            ];
        }
    } catch (\Exception $e) {
        \Log::error("Presence channel auth error: " . $e->getMessage());
    }
    return false;
});
