<?php

namespace App\Services\CRM;

use App\Models\Contact;
use App\Models\CrmActivity;
use App\Models\CrmLead;
use App\Models\CrmOrder;
use App\Models\Conversation;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ActivityService
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly TimelineService $timelineService
    ) {
    }

    public function paginate(?int $userId = null, bool $mineOnly = false, int $perPage = 50): LengthAwarePaginator
    {
        return CrmActivity::query()
            ->with([
                'contact:id,name,lastname,phone_e164,wa_id',
                'lead:id,title,status,stage_id',
                'assignee:id,name',
                'conversation:id,contact_id,status,last_message_at',
                'order:id,contact_id,external_order_id,order_no,status,total_amount,currency',
            ])
            ->when($mineOnly && $userId, fn ($q) => $q->where('assigned_user_id', $userId))
            ->orderBy('status')
            ->orderBy('due_at')
            ->paginate($perPage);
    }

    public function create(array $validated, int $creatorId): CrmActivity
    {
        $this->assertRelatedRecordsInTenant($validated);

        $payload = $validated;
        $payload['created_by'] = $creatorId;
        $payload['status'] = $payload['status'] ?? 'open';

        $created = CrmActivity::query()->create($payload)
            ->load([
                'contact:id,name,lastname,phone_e164,wa_id',
                'lead:id,title,status,stage_id',
                'assignee:id,name',
                'conversation:id,contact_id,status,last_message_at',
                'order:id,contact_id,external_order_id,order_no,status,total_amount,currency',
            ]);

        $this->recordActivityTimelineEvent($created, 'activity_created', $creatorId);

        return $created;
    }

    public function complete(CrmActivity $activity, ?int $completedBy = null): CrmActivity
    {
        $activity->status = 'completed';
        $activity->completed_at = now();
        $activity->save();

        $completed = $activity->refresh()->load([
            'contact:id,name,lastname,phone_e164,wa_id',
            'lead:id,title,status,stage_id',
            'assignee:id,name',
            'conversation:id,contact_id,status,last_message_at',
            'order:id,contact_id,external_order_id,order_no,status,total_amount,currency',
        ]);

        $this->recordActivityTimelineEvent($completed, 'activity_completed', $completedBy);

        return $completed;
    }

    public function markReminderDispatched(CrmActivity $activity): void
    {
        if ($activity->status !== 'open' || $activity->completed_at) {
            return;
        }

        if ($activity->reminder_dispatched_at) {
            return;
        }

        $activity->reminder_dispatched_at = now();
        $activity->save();
    }

    private function assertRelatedRecordsInTenant(array $payload): void
    {
        if (!empty($payload['contact_id'])) {
            Contact::query()->findOrFail((int) $payload['contact_id']);
        }

        if (!empty($payload['lead_id'])) {
            CrmLead::query()->findOrFail((int) $payload['lead_id']);
        }

        if (!empty($payload['conversation_id'])) {
            Conversation::query()->findOrFail((int) $payload['conversation_id']);
        }

        if (!empty($payload['order_id'])) {
            CrmOrder::query()->findOrFail((int) $payload['order_id']);
        }

        if (!empty($payload['assigned_user_id'])) {
            $tenantId = (int) ($this->tenantContext->tenantId() ?: 0);
            $exists = User::query()
                ->where('id', (int) $payload['assigned_user_id'])
                ->when($tenantId > 0, fn ($q) => $q->where('tenant_id', $tenantId))
                ->exists();

            abort_unless($exists, 404, 'Assigned user not found.');
        }
    }

    private function recordActivityTimelineEvent(CrmActivity $activity, string $type, ?int $createdBy = null): void
    {
        $contactId = (int) ($activity->contact_id ?: 0);
        if (!$contactId && $activity->lead_id) {
            $lead = CrmLead::query()->find($activity->lead_id);
            $contactId = (int) ($lead?->contact_id ?: 0);
        }

        if (!$contactId) {
            return;
        }

        $this->timelineService->addEvent(
            contactId: $contactId,
            type: $type,
            payload: [
                'activity_id' => $activity->id,
                'lead_id' => $activity->lead_id,
                'conversation_id' => $activity->conversation_id,
                'order_id' => $activity->order_id,
                'title' => $activity->title,
                'activity_type' => $activity->type,
                'status' => $activity->status,
                'due_at' => optional($activity->due_at)->toISOString(),
                'assigned_user_id' => $activity->assigned_user_id,
            ],
            occurredAt: $type === 'activity_completed'
                ? ($activity->completed_at ?: now())
                : ($activity->created_at ?: now()),
            createdBy: $createdBy
        );
    }
}
