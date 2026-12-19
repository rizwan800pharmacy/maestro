<?php

namespace App\Services\CRM;

use App\Models\CrmLead;
use App\Models\CrmLeadSource;
use App\Models\CrmLeadStage;
use App\Models\CrmLeadStageHistory;
use App\Models\CrmActivity;
use App\Models\CrmTimelineEvent;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\User;
use App\Services\Auth\PermissionService;
use App\Services\AuditLogService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class LeadService
{
    public function __construct(
        private readonly PermissionService $permissionService,
        private readonly TenantContext $tenantContext,
        private readonly TimelineService $timelineService,
        private readonly AuditLogService $auditLogService
    ) {
    }

    public function paginate(?string $search = null, ?int $stageId = null, int $perPage = 50): LengthAwarePaginator
    {
        $this->ensureDefaultStages();

        return CrmLead::query()
            ->with(['contact:id,name,lastname,phone_e164,wa_id', 'stage:id,name,position,is_won,is_lost', 'owner:id,name', 'source:id,name,type'])
            ->when($stageId, fn ($q) => $q->where('stage_id', $stageId))
            ->when($search !== null && trim($search) !== '', function ($query) use ($search) {
                $like = '%' . trim($search) . '%';
                $query->where(function ($inner) use ($like) {
                    $inner->where('title', 'like', $like)
                        ->orWhereHas('contact', function ($contactQuery) use ($like) {
                            $contactQuery->where('name', 'like', $like)
                                ->orWhere('lastname', 'like', $like)
                                ->orWhere('phone_e164', 'like', $like);
                        });
                });
            })
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function create(array $validated): CrmLead
    {
        $this->ensureDefaultStages();
        $payload = $this->normalizePayload($validated);
        $this->assertRelatedRecordsInTenant($payload);

        if (empty($payload['stage_id'])) {
            $payload['stage_id'] = (int) CrmLeadStage::query()->orderBy('position')->value('id');
        }

        $lead = CrmLead::query()->create($payload);

        CrmLeadStageHistory::query()->create([
            'tenant_id' => $lead->tenant_id,
            'lead_id' => $lead->id,
            'from_stage_id' => null,
            'to_stage_id' => $lead->stage_id,
            'changed_by' => $lead->owner_user_id,
            'changed_at' => now(),
            'reason' => 'Lead created',
        ]);

        $this->timelineService->addEvent(
            contactId: (int) $lead->contact_id,
            type: 'lead_created',
            payload: [
                'lead_id' => $lead->id,
                'title' => $lead->title,
                'stage_id' => $lead->stage_id,
                'status' => $lead->status,
                'value_decimal' => $lead->value_decimal,
                'currency' => $lead->currency,
            ],
            occurredAt: $lead->created_at ?: now(),
            createdBy: $lead->owner_user_id ? (int) $lead->owner_user_id : null
        );

        return $lead->refresh()->load(['contact:id,name,lastname,phone_e164,wa_id', 'stage:id,name,position,is_won,is_lost', 'owner:id,name', 'source:id,name,type']);
    }

    public function update(CrmLead $lead, array $validated): CrmLead
    {
        $payload = $this->normalizePayload($validated);
        $this->assertRelatedRecordsInTenant($payload);
        $lead->update($payload);

        return $lead->refresh()->load(['contact:id,name,lastname,phone_e164,wa_id', 'stage:id,name,position,is_won,is_lost', 'owner:id,name', 'source:id,name,type']);
    }

    public function moveStage(CrmLead $lead, int $toStageId, User $actor, ?string $reason = null): CrmLead
    {
        $toStage = CrmLeadStage::query()->findOrFail($toStageId);
        $fromStageId = (int) $lead->stage_id;
        $fromStatus = (string) $lead->status;

        if ($fromStageId === (int) $toStage->id) {
            return $lead->load(['contact:id,name,lastname,phone_e164,wa_id', 'stage:id,name,position,is_won,is_lost', 'owner:id,name', 'source:id,name,type']);
        }

        if (($toStage->is_won || $toStage->is_lost) && !$this->permissionService->hasPermission($actor, 'crm.leads.close')) {
            abort(403, 'Forbidden.');
        }

        $lead->stage_id = $toStage->id;
        $lead->status = $toStage->is_won ? 'won' : ($toStage->is_lost ? 'lost' : 'open');
        $lead->save();

        CrmLeadStageHistory::query()->create([
            'tenant_id' => $lead->tenant_id,
            'lead_id' => $lead->id,
            'from_stage_id' => $fromStageId,
            'to_stage_id' => $toStage->id,
            'changed_by' => $actor->id,
            'changed_at' => now(),
            'reason' => $reason,
        ]);

        $this->timelineService->addEvent(
            contactId: (int) $lead->contact_id,
            type: 'lead_stage_changed',
            payload: [
                'lead_id' => $lead->id,
                'from_stage_id' => $fromStageId,
                'to_stage_id' => $toStage->id,
                'reason' => $reason,
            ],
            occurredAt: now(),
            createdBy: (int) $actor->id
        );
        $this->auditLogService->log(
            event: 'crm.lead.stage_changed',
            fromValue: [
                'lead_id' => $lead->id,
                'stage_id' => $fromStageId,
                'status' => $fromStatus,
            ],
            toValue: [
                'lead_id' => $lead->id,
                'stage_id' => (int) $toStage->id,
                'status' => $lead->status,
                'reason' => $reason,
            ],
            note: $this->auditLogService->modelNote($lead),
        );
        $this->createStageMoveFollowUpActivity($lead, $toStage, $actor);

        return $lead->refresh()->load(['contact:id,name,lastname,phone_e164,wa_id', 'stage:id,name,position,is_won,is_lost', 'owner:id,name', 'source:id,name,type']);
    }

    public function pipeline(): array
    {
        $this->ensureDefaultStages();

        $stages = CrmLeadStage::query()
            ->orderBy('position')
            ->get(['id', 'name', 'position', 'is_won', 'is_lost']);

        $leads = CrmLead::query()
            ->with(['contact:id,name,lastname,phone_e164,wa_id', 'stage:id,name,position,is_won,is_lost', 'owner:id,name', 'source:id,name,type'])
            ->orderByDesc('updated_at')
            ->get();

        $contactIds = $leads->pluck('contact_id')->filter()->unique()->values();

        $lastMessageByContact = Conversation::query()
            ->whereIn('contact_id', $contactIds)
            ->selectRaw('contact_id, MAX(last_message_at) as last_message_at')
            ->groupBy('contact_id')
            ->get()
            ->keyBy('contact_id');

        $nextActivityByContact = CrmActivity::query()
            ->whereIn('contact_id', $contactIds)
            ->whereIn('status', ['open', 'pending'])
            ->whereNotNull('due_at')
            ->selectRaw('contact_id, MIN(due_at) as next_activity_due_at')
            ->groupBy('contact_id')
            ->get()
            ->keyBy('contact_id');

        $orderEventsByContact = CrmTimelineEvent::query()
            ->whereIn('contact_id', $contactIds)
            ->whereIn('type', ['order_created', 'order_status_changed'])
            ->selectRaw('contact_id, COUNT(*) as order_count')
            ->groupBy('contact_id')
            ->get()
            ->keyBy('contact_id');

        $leads = $leads->map(function (CrmLead $lead) use ($lastMessageByContact, $nextActivityByContact, $orderEventsByContact) {
            $contactId = (int) $lead->contact_id;

            $lead->last_message_at = optional($lastMessageByContact->get($contactId))->last_message_at;
            $lead->next_activity_due_at = optional($nextActivityByContact->get($contactId))->next_activity_due_at;
            $lead->order_count = (int) (optional($orderEventsByContact->get($contactId))->order_count ?? 0);
            // Placeholder until crm_orders aggregation is introduced.
            $lead->order_value = 0;

            return $lead;
        });

        $byStage = $leads->groupBy('stage_id');

        return $stages->map(function (CrmLeadStage $stage) use ($byStage) {
            return [
                'id' => $stage->id,
                'name' => $stage->name,
                'position' => $stage->position,
                'is_won' => $stage->is_won,
                'is_lost' => $stage->is_lost,
                'leads' => ($byStage->get($stage->id) ?? collect())->values(),
                'count' => (int) (($byStage->get($stage->id) ?? collect())->count()),
            ];
        })->all();
    }

    public function listActiveSources(): Collection
    {
        return CrmLeadSource::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'is_active']);
    }

    private function normalizePayload(array $validated): array
    {
        $payload = $validated;

        if (array_key_exists('value_decimal', $payload) && $payload['value_decimal'] === '') {
            $payload['value_decimal'] = null;
        }

        if (!empty($payload['currency'])) {
            $payload['currency'] = strtoupper((string) $payload['currency']);
        }

        return $payload;
    }

    private function assertRelatedRecordsInTenant(array $payload): void
    {
        if (!empty($payload['contact_id'])) {
            $contactId = (int) $payload['contact_id'];
            $tenantId = (int) ($payload['tenant_id'] ?? $this->tenantContext->tenantId() ?? 0);

            $contactQuery = Contact::query()
                ->withoutGlobalScope('tenant')
                ->where('id', $contactId);

            if ($tenantId > 0) {
                $contactQuery->where('tenant_id', $tenantId);
            }

            $contactQuery->firstOrFail();
        }

        if (!empty($payload['stage_id'])) {
            CrmLeadStage::query()->findOrFail((int) $payload['stage_id']);
        }

        if (!empty($payload['source_id'])) {
            CrmLeadSource::query()->findOrFail((int) $payload['source_id']);
        }

        if (!empty($payload['owner_user_id'])) {
            $tenantId = (int) ($this->tenantContext->tenantId() ?: 0);
            $exists = User::query()
                ->where('id', (int) $payload['owner_user_id'])
                ->when($tenantId > 0, fn ($q) => $q->where('tenant_id', $tenantId))
                ->exists();
            abort_unless($exists, 404, 'Owner user not found.');
        }
    }

    private function ensureDefaultStages(): void
    {
        if (CrmLeadStage::query()->exists()) {
            return;
        }

        $defaults = [
            ['name' => 'New', 'position' => 1, 'is_won' => false, 'is_lost' => false],
            ['name' => 'Contacted', 'position' => 2, 'is_won' => false, 'is_lost' => false],
            ['name' => 'Qualified', 'position' => 3, 'is_won' => false, 'is_lost' => false],
            ['name' => 'Proposal', 'position' => 4, 'is_won' => false, 'is_lost' => false],
            ['name' => 'Won', 'position' => 5, 'is_won' => true, 'is_lost' => false],
            ['name' => 'Lost', 'position' => 6, 'is_won' => false, 'is_lost' => true],
        ];

        foreach ($defaults as $stage) {
            CrmLeadStage::query()->create($stage);
        }
    }

    private function createStageMoveFollowUpActivity(CrmLead $lead, CrmLeadStage $toStage, User $actor): void
    {
        if (!config('crm.stage_move_activity.enabled', true)) {
            return;
        }
        if ($toStage->is_won || $toStage->is_lost) {
            return;
        }

        $hasOpenTask = CrmActivity::query()
            ->where('lead_id', $lead->id)
            ->whereIn('status', ['open', 'pending'])
            ->exists();
        if ($hasOpenTask) {
            return;
        }

        $baseHours = (int) config('crm.stage_move_activity.default_due_hours', 24);
        $stageRules = (array) config('crm.stage_move_activity.stage_due_hours', []);
        $stageKey = mb_strtolower((string) $toStage->name);
        $stageHours = (int) ($stageRules[$stageKey] ?? $baseHours);
        $dueAt = now()->addHours(max(1, $stageHours));

        $activity = CrmActivity::query()->create([
            'tenant_id' => $lead->tenant_id,
            'contact_id' => $lead->contact_id,
            'lead_id' => $lead->id,
            'type' => 'follow_up',
            'title' => "Follow up after stage move: {$toStage->name}",
            'due_at' => $dueAt,
            'assigned_user_id' => $lead->owner_user_id ?: $actor->id,
            'status' => 'open',
            'created_by' => $actor->id,
        ]);

        $this->timelineService->addEvent(
            contactId: (int) $lead->contact_id,
            type: 'activity_created',
            payload: [
                'activity_id' => (int) $activity->id,
                'lead_id' => (int) $lead->id,
                'title' => $activity->title,
                'activity_type' => $activity->type,
                'status' => $activity->status,
                'due_at' => $dueAt->toISOString(),
                'assigned_user_id' => $activity->assigned_user_id,
                'automation' => 'lead_stage_move',
            ],
            occurredAt: now(),
            createdBy: (int) $actor->id
        );
    }
}
