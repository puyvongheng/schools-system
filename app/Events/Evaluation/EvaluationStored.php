<?php

namespace App\Events\Evaluation;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EvaluationStored implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $formId;

    public function __construct($formId)
    {
        $this->formId = $formId;
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('evaluation.' . $this->formId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'EvaluationStored';
    }
}
