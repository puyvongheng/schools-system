<?php

namespace App\Services\Realtime;

use App\Events\SystemNotificationEvent;
use App\Events\BroadcastEvent;
use App\Events\SystemAlertEvent;

class ReverbService
{
    /**
     * Send real-time event to a specific user.
     */
    public function sendToUser(int $userId, string $event, array $data): void
    {
        broadcast(new SystemNotificationEvent(
            receiver_id: $userId,
            event_type: $event,
            payload: $data
        ));
    }
    

  
    // public function sendToChannel(string $channel, string $event, array $data): void
    // {
    //     broadcast(new BroadcastEvent(
    //         channel: $channel,
    //         event_type: $event,
    //         payload: $data
    //     ));
    // }


    // public function sendSystemAlert(string $title, string $message): void
    // {
    //     broadcast(new SystemAlertEvent($title, $message));
    // }
}
