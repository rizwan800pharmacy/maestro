<?php

namespace App\Console\Commands;

use App\Jobs\SendActivityReminderJob;
use App\Models\CrmActivity;
use Illuminate\Console\Command;

class DispatchActivityReminders extends Command
{
    protected $signature = 'crm:dispatch-activity-reminders';

    protected $description = 'Dispatch reminder jobs for due CRM activities';

    public function handle(): int
    {
        $activities = CrmActivity::query()
            ->where('status', 'open')
            ->whereNull('completed_at')
            ->whereNull('reminder_dispatched_at')
            ->where('due_at', '<=', now())
            ->limit(500)
            ->get(['id']);

        foreach ($activities as $activity) {
            SendActivityReminderJob::dispatch((int) $activity->id);
        }

        $this->info('Dispatched reminders: ' . $activities->count());

        return self::SUCCESS;
    }
}
