<?php

namespace App\Jobs;

use App\Models\CrmActivity;
use App\Services\CRM\ActivityService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendActivityReminderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $activityId)
    {
        $this->connection = 'redis';
        $this->queue = 'default';
        $this->afterCommit = true;
    }

    public function handle(ActivityService $activityService): void
    {
        $activity = CrmActivity::query()->find($this->activityId);
        if (!$activity) {
            return;
        }

        $activityService->markReminderDispatched($activity);

        // Placeholder for future notification channels (email/WhatsApp/in-app).
        Log::info('CRM activity reminder dispatched', [
            'activity_id' => $activity->id,
            'tenant_id' => $activity->tenant_id,
            'assigned_user_id' => $activity->assigned_user_id,
            'due_at' => optional($activity->due_at)->toDateTimeString(),
        ]);
    }
}
