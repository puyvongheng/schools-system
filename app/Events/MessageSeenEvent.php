<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class MessageSeenEvent implements ShouldBroadcast
{
    public $channel_uuid;
    public $type;
    public $seen_by;
    public $seen_list; // list of avatars

    public function __construct($channel, $userId)
    {
        $this->channel_uuid = $channel->channel_uuid;
        $this->type = $channel->type;
        $this->seen_by = $userId;
    }


    public function broadcastOn()
    {
        return [
            $this->type === 'group'
                ? new PrivateChannel("chat.group.{$this->channel_uuid}")
                : new PrivateChannel("chat.private.{$this->channel_uuid}")
        ];
    }

    public function broadcastAs()
    {
        return 'message.seen';
    }
}
