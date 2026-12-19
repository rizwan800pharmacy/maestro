<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\CrmLead;
use App\Services\CRM\LeadLinkService;
use App\Services\CRM\LeadService;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    public function __construct(
        private readonly LeadService $leadService,
        private readonly LeadLinkService $leadLinkService
    ) {
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', CrmLead::class);

        $perPage = (int) $request->query('per_page', 50);
        $search = $request->query('search');
        $stageId = $request->query('stage_id') ? (int) $request->query('stage_id') : null;

        return $this->leadService->paginate($search, $stageId, $perPage);
    }

    public function store(Request $request)
    {
        $this->authorize('create', CrmLead::class);

        $validated = $request->validate([
            'contact_id' => 'required|integer|exists:contacts,id',
            'title' => 'required|string|max:191',
            'value_decimal' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'stage_id' => 'nullable|integer|exists:crm_lead_stages,id',
            'owner_user_id' => 'nullable|integer|exists:users,id',
            'source_id' => 'nullable|integer|exists:crm_lead_sources,id',
            'expected_close_date' => 'nullable|date',
            'status' => 'nullable|string|in:open,won,lost',
        ]);

        $lead = $this->leadService->create($validated);

        return response()->json([
            'success' => true,
            'data' => $lead,
        ], 201);
    }

    public function update(Request $request, string $id)
    {
        $lead = CrmLead::query()->findOrFail($id);
        $this->authorize('update', $lead);

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:191',
            'value_decimal' => 'sometimes|nullable|numeric|min:0',
            'currency' => 'sometimes|nullable|string|size:3',
            'stage_id' => 'sometimes|nullable|integer|exists:crm_lead_stages,id',
            'owner_user_id' => 'sometimes|nullable|integer|exists:users,id',
            'source_id' => 'sometimes|nullable|integer|exists:crm_lead_sources,id',
            'expected_close_date' => 'sometimes|nullable|date',
            'status' => 'sometimes|nullable|string|in:open,won,lost',
        ]);

        $updated = $this->leadService->update($lead, $validated);

        return response()->json([
            'success' => true,
            'data' => $updated,
        ]);
    }

    public function moveStage(Request $request, string $id)
    {
        $lead = CrmLead::query()->findOrFail($id);
        $this->authorize('update', $lead);

        $validated = $request->validate([
            'to_stage_id' => 'required|integer|exists:crm_lead_stages,id',
            'reason' => 'nullable|string|max:255',
        ]);

        $updated = $this->leadService->moveStage(
            $lead,
            (int) $validated['to_stage_id'],
            $request->user(),
            $validated['reason'] ?? null
        );

        return response()->json([
            'success' => true,
            'data' => $updated,
        ]);
    }

    public function pipeline()
    {
        $this->authorize('viewAny', CrmLead::class);

        return response()->json([
            'success' => true,
            'data' => $this->leadService->pipeline(),
        ]);
    }

    public function sources()
    {
        $this->authorize('viewAny', CrmLead::class);

        return response()->json([
            'success' => true,
            'data' => $this->leadService->listActiveSources(),
        ]);
    }

    public function linkConversation(Request $request, string $conversationId)
    {
        $this->authorize('create', CrmLead::class);

        $user = $request->user();
        $tenantId = (int) ($user?->tenant_id ?? 0);

        $conversation = Conversation::query()
            ->withoutGlobalScope('tenant')
            ->where('id', $conversationId)
            ->when($tenantId > 0, function ($query) use ($tenantId) {
                $query->where(function ($inner) use ($tenantId) {
                    $inner->where('tenant_id', $tenantId)->orWhereNull('tenant_id');
                });
            })
            ->firstOrFail();

        if (empty($conversation->contact_id)) {
            return response()->json([
                'success' => false,
                'message' => 'Conversation does not have a linked contact.',
            ], 422);
        }

        $result = $this->leadLinkService->findOrCreateOpenLeadForConversation($conversation, $user);

        return response()->json([
            'success' => true,
            'created' => (bool) $result['created'],
            'data' => $result['lead'],
        ], $result['created'] ? 201 : 200);
    }
}
