<?php

namespace App\Jobs;

use App\Models\Contact;
use App\Models\Conversation;
use App\Services\AI\AiBotService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class HandleInboundAiBotReply implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $conversationId,
        public int $contactId,
        public string $messageText
    ) {
    }

    public function handle(AiBotService $aiBotService): void
    {
        $conversation = Conversation::query()
            ->withoutGlobalScope('tenant')
            ->find($this->conversationId);
        $contact = Contact::query()
            ->withoutGlobalScope('tenant')
            ->find($this->contactId);

        if (!$conversation || !$contact) {
            return;
        }

        $aiBotService->maybeAutoReplyFromInbound($conversation, $contact, $this->messageText);
    }
}

