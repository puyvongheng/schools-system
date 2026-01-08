<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Queue\SerializesModels;

class SystemNotificationEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int   $receiver_id;     // notify user
    public array $payload;         // notification data
    public string $event_type;     // what type? friend_request, like, etc.
    public string $channelName;    // private channel

    /**
     * Universal Notification
     */
    public function __construct(
        int $receiver_id,
        string $event_type,
        array $payload
    ) {
        $this->receiver_id = $receiver_id;
        $this->event_type  = $event_type;       // e.g. friend_request, order_created
        $this->payload     = $payload;          // data to send to frontend

        // Channel name (private)
        $this->channelName = "notification.user." . $receiver_id;
    }


    /**
     * Broadcast channel (Private)
     */
    public function broadcastOn()
    {
        return new PrivateChannel($this->channelName);
    }


    /**
     * Broadcast alias
     */
    public function broadcastAs()
    {
        return 'system.notification';
    }
}
