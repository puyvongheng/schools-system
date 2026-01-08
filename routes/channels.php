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
