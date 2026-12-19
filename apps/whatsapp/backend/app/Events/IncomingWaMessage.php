<?php
namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Queue\SerializesModels;

class IncomingWaMessage implements ShouldBroadcast
{
    use SerializesModels;

    public function __construct(public int $conversationId, public array $payload) {}

    public function broadcastOn(): Channel
    {   // per-conversation private channel
        return new PrivateChannel('wa.conversation.'.$this->conversationId);
    }

    public function broadcastAs(): string
    {   return 'message.incoming'; }
}
