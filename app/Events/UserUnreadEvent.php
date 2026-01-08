<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class UserUnreadEvent implements ShouldBroadcast
{
    public $message;
    public $sender;
    public $channel_id;
    public $channel_type;
    public $userId;

    public function __construct($message, $receiverId, $channel)
    {
        $message->load('sender');

        $this->message = [
            'message_plain' => $message->message_plain,
        ];

        $this->sender = [
            'id'   => $message->sender->id,
            'name' => $message->sender->name,
        ];

        $this->channel_id   = $channel->id;
        $this->channel_type = $channel->type;
        $this->userId       = $receiverId;
    }

    public function broadcastOn()
    {
        return new PrivateChannel('user.' . $this->userId);
    }

    public function broadcastAs()
    {
        return 'user.unread';
    }
}
