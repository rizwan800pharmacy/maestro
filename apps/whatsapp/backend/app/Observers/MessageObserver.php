<?php

namespace App\Observers;

use App\Models\Message;
use App\Services\CRM\TimelineService;

class MessageObserver
{
    public function __construct(
        private readonly TimelineService $timelineService
    ) {
    }

    public function created(Message $message): void
    {
        $this->timelineService->recordMessageEvent($message);
    }
}
