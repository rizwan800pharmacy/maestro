<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\AnalyticsService;
use App\Services\Tenancy\TenantContext;
use App\Models\Department;

class AgentController 
{
    public function __construct(
        private readonly TenantContext $tenantContext
    ) {}

/**
     * Get department IDs that an agent can see based on visibility rules
     * 
     * Rules:
     * - Admins can see ALL departments
     * - Non-admin users can only see their own department
     * - Users without a department can see all departments
     */
    private function getVisibleDepartmentIds($agentDepartmentId, $isAdmin, ?int $tenantId = null)
    {
        $departmentQuery = Department::query()
            ->withoutGlobalScope('tenant')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId));

        if ($isAdmin) {
            // Admins can see all departments
            return $departmentQuery->pluck('id')->toArray();
        }
        
        if ($agentDepartmentId) {
            // Non-admin users with a department can only see their own department
            return [$agentDepartmentId];
        }
        
        // Users without department can see all departments
        return $departmentQuery->pluck('id')->toArray();
    }

    /**
     * Get conversation counts for an agent based on department visibility rules
     */
    private function getConversationCounts($agentId, $agentDepartmentId, $isAdmin, $allConversations, ?int $tenantId = null)
    {
        // Get visible department IDs for this agent
        $visibleDeptIds = $this->getVisibleDepartmentIds($agentDepartmentId, $isAdmin, $tenantId);
        
        // Filter conversations by visibility (clone to avoid modifying original)
        $visibleConversations = $allConversations->filter(function($conv) use ($visibleDeptIds) {
            return in_array($conv->department_id, $visibleDeptIds);
        });
        
        // ALL count: Active conversations (excludes null dept) - already filtered
        $allCount = $visibleConversations->whereNotNull('department_id')->count();
        
        // MINE count: Assigned to this agent
        $mineCount = $visibleConversations
            ->where('assigned_to', $agentId)
            ->whereNotNull('department_id')
            ->count();
        
        // AWAITING - get full conversations
        $awaitingConversations = $visibleConversations
            ->where('status', 'awaiting')
            ->whereNotNull('department_id')
            ->values();
        
        // ON-HOLD count
        $onholdCount = $visibleConversations
            ->where('status', 'onhold')
            ->whereNotNull('department_id')
            ->count();
        
        // RESOLVED count - get from DB (not loaded in memory)
        $resolvedCount = DB::table('conversations')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->whereIn('department_id', $visibleDeptIds)
            ->whereIn('status', ['resolve', 'resolved'])
            ->whereNotNull('department_id')
            ->count();
        
        // NO DEPT - get from DB
        $noDeptConversations = Conversation::whereNull('department_id')
            ->withoutGlobalScope('tenant')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->with([
                'contact' => function ($query) use ($tenantId) {
                    $query
                        ->withoutGlobalScope('tenant')
                        ->when($tenantId > 0, fn ($q) => $q->where('contacts.tenant_id', $tenantId))
                        ->select('id', 'tenant_id', 'wa_id', 'name', 'lastname', 'phone_e164');
                },
                'lastMessage' => function ($query) use ($tenantId) {
                    $query
                        ->withoutGlobalScope('tenant')
                        ->when($tenantId > 0, fn ($q) => $q->where('messages.tenant_id', $tenantId))
                        ->select('messages.id', 'messages.tenant_id', 'messages.conversation_id', 'messages.body', 'messages.created_at', 'messages.type', 'messages.metadata');
                },
            ])
            ->orderByDesc('last_message_at')
            ->get();
        
        return [
            'all' => $allCount,
            'mine' => $mineCount,
            'awaiting' => $awaitingConversations->count(),
            'awaiting_conversations' => $awaitingConversations->map(fn ($conv) => $this->serializeConversation($conv))->values(),
            'onhold' => $onholdCount,
            'resolved' => $resolvedCount,
            'no_dept' => $noDeptConversations->count(),
            'no_dept_conversations' => $noDeptConversations->map(fn ($conv) => $this->serializeConversation($conv))->values(),
        ];
    }
    
    /**
     * Get conversation counts broken down by department
     */
    private function getConversationCountsByDept($agentId, $agentDepartmentId, $isAdmin, $allConversations, ?int $tenantId = null)
    {
        // Get visible department IDs for this agent
        $visibleDeptIds = $this->getVisibleDepartmentIds($agentDepartmentId, $isAdmin, $tenantId);
        
        // Get all departments with their slugs
        $departments = Department::query()
            ->withoutGlobalScope('tenant')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->get()
            ->keyBy('id');
        
        // Filter conversations by visibility
        $visibleConversations = $allConversations->filter(function($conv) use ($visibleDeptIds) {
            return in_array($conv->department_id, $visibleDeptIds);
        });
        
        // Group conversations by department
        $countsByDept = [];
        foreach ($departments as $deptId => $dept) {
            if (!in_array($deptId, $visibleDeptIds)) {
                continue;
            }
            
            $deptConversations = $visibleConversations->where('department_id', $deptId);
            
            if ($deptConversations->isEmpty()) {
                continue;
            }
            
            // Filter by status in memory (all already exclude resolved)
            $allConvs = $deptConversations->values();
            $mineConvs = $deptConversations->where('assigned_to', $agentId)->values();
            $awaitingConvs = $deptConversations->where('status', 'awaiting')->values();
            $onholdConvs = $deptConversations->where('status', 'onhold')->values();
            
            // Get resolved count from DB
            $resolvedCount = DB::table('conversations')
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('department_id', $deptId)
                ->whereIn('status', ['resolve', 'resolved'])
                ->count();
            
            $countsByDept[$dept->slug] = [
                'all' => $allConvs->count(),
                'all_conversations' => $allConvs->map(fn ($conv) => $this->serializeConversation($conv))->values(),
                'mine' => $mineConvs->count(),
                'mine_conversations' => $mineConvs->map(fn ($conv) => $this->serializeConversation($conv))->values(),
                'awaiting' => $awaitingConvs->count(),
                'awaiting_conversations' => $awaitingConvs->map(fn ($conv) => $this->serializeConversation($conv))->values(),
                'onhold' => $onholdConvs->count(),
                'onhold_conversations' => $onholdConvs->map(fn ($conv) => $this->serializeConversation($conv))->values(),
                'resolved' => $resolvedCount,
                'no_dept' => 0,
            ];
        }
        
        return $countsByDept;
    }

    private function serializeConversation($conv): array
    {
        $contact = $conv->contact;
        $fullName = trim(implode(' ', array_filter([
            (string) ($contact?->name ?? ''),
            (string) ($contact?->lastname ?? ''),
        ])));
        $customerName = $fullName !== ''
            ? $fullName
            : ((string) ($contact?->phone_e164 ?? $contact?->wa_id ?? ('Customer #' . $conv->id)));

        return [
            'id' => $conv->id,
            'tenant_id' => $conv->tenant_id,
            'contact_id' => $conv->contact_id,
            'department_id' => $conv->department_id,
            'assigned_to' => $conv->assigned_to,
            'status' => $conv->status,
            'last_message_at' => $conv->last_message_at,
            'unread_count' => $conv->unread_count,
            'is_unread' => $conv->is_unread,
            'awaiting_dept' => $conv->awaiting_dept,
            'onhold_at' => $conv->onhold_at,
            'onhold_reason' => $conv->onhold_reason,
            'onhold_details' => $conv->onhold_details,
            'tags' => $conv->tags,
            'customer_name' => $customerName,
            'phone' => $contact?->phone_e164 ?? $contact?->wa_id,
            'contact' => $contact ? [
                'id' => $contact->id,
                'name' => $contact->name,
                'lastname' => $contact->lastname,
                'phone_e164' => $contact->phone_e164,
                'wa_id' => $contact->wa_id,
            ] : null,
            'last_message' => $conv->lastMessage ?? null,
            'is_pinned' => (bool) ($conv->is_pinned ?? false),
            'pin' => $conv->pin ?? null,
        ];
    }


    public function index()
    {
        $authTenantId = (int) (auth()->user()?->tenant_id ?? 0);
        $isSuperAdmin = !empty(auth()->user()?->is_super_admin);
        $tenantId = $authTenantId > 0
            ? $authTenantId
            : ($isSuperAdmin ? 0 : (int) ($this->tenantContext->tenantId() ?? 0));

        // Load ONLY active conversations (exclude resolved) with relationships
			$allConversations = Conversation::query()
            ->withoutGlobalScope('tenant')
            ->with([
                'contact' => function($query) use ($tenantId) {
                    $query
                        ->withoutGlobalScope('tenant')
                        ->when($tenantId > 0, fn ($q) => $q->where('contacts.tenant_id', $tenantId))
                        ->select('id', 'tenant_id', 'wa_id', 'name', 'lastname', 'phone_e164');
                },
                'lastMessage' => function($query) use ($tenantId) {
                    $query
                        ->withoutGlobalScope('tenant')
                        ->when($tenantId > 0, fn ($q) => $q->where('messages.tenant_id', $tenantId))
                        ->select('messages.id', 'messages.tenant_id', 'messages.conversation_id', 'messages.body', 'messages.created_at', 'messages.type', 'messages.metadata');
                },
                'conversationPins' => function ($query) {
                    $query->where(function($q) {
                        $q->where('expires_at', '>', now())->orWhereNull('expires_at');
                    });
                },
                'conversationPins.user:id,name'
            ])
            ->select('id', 'tenant_id', 'contact_id', 'assigned_to', 'department_id', 'status', 'last_message_at', 'unread_count', 'awaiting_dept', 'onhold_at', 'onhold_reason', 'onhold_details', 'is_unread', 'tags')
            ->when($tenantId > 0, fn ($q) => $q->where('tenant_id', $tenantId))
            ->whereNotIn('status', ['resolve', 'resolved'])
            ->orderByDesc('last_message_at')
            ->get()
            ->map(function($conv) {
                // Add is_pinned and pin fields
                $conv->is_pinned = $conv->conversationPins && $conv->conversationPins->isNotEmpty();
                $conv->pin = $conv->conversationPins->first() ?? null;
                // Hide conversationPins array from JSON to reduce payload size
                $conv->makeHidden('conversationPins');
                return $conv;
            });

        $openSub = DB::table('conversations')
            ->select('assigned_to', DB::raw('COUNT(*) as open_cnt'))
            ->when($tenantId > 0, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('status', '<>', 'resolve')
            ->groupBy('assigned_to');

        $q = User::query()
            ->select('users.*', DB::raw('COALESCE(open.open_cnt,0) as open_cnt'))
            ->leftJoinSub($openSub, 'open', 'open.assigned_to', '=', 'users.id')
            ->when($tenantId > 0, fn ($query) => $query->where('users.tenant_id', $tenantId));

        $agents = $q->get();
		
    	// Add conversation counts to each agent
        $agents->transform(function($agent) use ($allConversations, $tenantId) {
            // Filter conversations for this agent (same as existing 'conversations' field)
            $agent->conversations = $allConversations
                ->where('assigned_to', $agent->id)
                ->values();
            
            $agent->conversation_counts = $this->getConversationCounts(
                $agent->id,
                $agent->department_id,
                $agent->is_admin,
                $allConversations,
                $tenantId
            );
            
            $agent->conversation_counts_by_dept = $this->getConversationCountsByDept(
                $agent->id,
                $agent->department_id,
                $agent->is_admin,
                $allConversations,
                $tenantId
            );
            
            return $agent;
        });
    
        return response()->json([
            'success' => true,
            'data' => $agents->toArray()
        ]);
    }

    public function getAgentAnalytics(Request $request, AnalyticsService $analytics)
    {
        $from = $request->query('from');
        $to = $request->query('to');

        $result = $analytics->agentAggregates(['from' => $from, 'to' => $to]);

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }


// 	public function index()
//     {
    
//         $openSub = DB::table('conversations')
//             ->select('assigned_to', DB::raw('COUNT(*) as open_cnt'))
//             ->where('status', '<>', 'resolve')
//             ->groupBy('assigned_to');
    
//     	$q = User::query()
//             ->select('users.*', DB::raw('COALESCE(open.open_cnt,0) as open_cnt'))
//             ->leftJoinSub($openSub, 'open', 'open.assigned_to', '=', 'users.id');
    
    
//     	$agents = $q->get();
    
//     	return response()->json([
//         	'success' => true,
//         	'data' => $agents->toArray()
//         ]);
//     }

    public function changeStatus(Request $request)
    {
        $validated = $request->validate([
            'agent_id' => 'required|exists:users,id',
            'presence' => 'required|string'
        ]);

        try {
            $user = User::query()->where('id', $validated['agent_id']);
            $user->update([
                'presence' => $validated['presence']
            ]);
            return response()->json([
                'success' => true,
                'message'   => $user
            ], 200);
        } catch(\Exception $e) {
            return response()->json([
                'success' => false,
                'error'   => $e->getMessage()
            ], 500);
        }
    }
}
