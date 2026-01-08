<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Queue\SerializesModels;

class ChatMessageEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;
    public $channel_uuid;
    public $type;


    public function __construct($message)
    {
        $message->load(['channel', 'sender']);

        $sender = $message->sender;
        // Fix avatar source
        $avatar = $sender->userInformation?->avatar
            ? asset('storage/' . $sender->userInformation->avatar)
            : asset('/default.png');


        $this->message = [
            'id'            => $message->id,
            'channel_id'    => $message->channel_id,
            'sender_id'     => $message->sender_id,
            'message_plain' => $message->message_plain,
            'message_type'  => $message->message_type,
            'is_read'       => $message->is_read,
            'read_at'       => $message->read_at,
            'created_at'    => $message->created_at,


            // 'sender_name'   => trim(
            //     ($sender->userInformation->first_name ?? '') . ' ' .
            //         ($sender->userInformation->last_name ?? '')
            // ) ?: $sender->email,

            // 'sender_avatar' => $avatar,
        ];


        
        $this->channel_uuid = $message->channel->channel_uuid;
        $this->type = $message->channel->type;
    }



    public function broadcastOn()
    {
        return $this->type === 'group'
            ? new PrivateChannel('chat.group.' . $this->channel_uuid)
            : new PrivateChannel('chat.private.' . $this->channel_uuid);
    }


    public function broadcastAs()
    {
        return 'chat.message';
    }
}
