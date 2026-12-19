<?php
// app/Http/Controllers/ConversationAssignController.php
namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Department;
use App\Models\User;
use App\Services\AssignmentService;
use Illuminate\Http\Request;
use App\Services\RouterService;
use App\Models\Message;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ConversationAssignController extends Controller
{
    public function __construct(
        private AssignmentService $svc,
        private RouterService $routerService
    ) {}

    // GET /api/agents?department_id=...
    public function agents(Request $r)
    {
        $dept = $r->integer('department_id');
        // Same query as pickAgent but return all eligible with their open_cnt
        $agents = app(AssignmentService::class)->pickList($dept); // optional helper
        // If you don't want a helper, repeat pickAgent's base query without ->first()
        return response()->json($agents);
    }

    // POST /api/conversations/{conversation}/assign   { "user_id": 12 }  // null => auto
    public function assign(Request $r, int $conversation)
    {
        $conversation = $this->resolveConversationForUser($r, $conversation);
        $departmentId = $r->input('department_id', $conversation->department_id);
        $userId = $r->input('user_id');
        $notes = $r->input('notes');
        $tenantId = (int) $r->user()->tenant_id;

        $user = null;
        if ($userId) {
            $user = User::query()
                ->where('tenant_id', $tenantId)
                ->findOrFail((int) $userId);
        }

        $targetDepartmentId = $user?->department_id ?: ($departmentId ? (int) $departmentId : null);
        $agent = $this->svc->assign(
            $conversation,
            $userId ? (int) $userId : null,
            $notes ?? null,
            $targetDepartmentId
        );

        if (! $agent) {
            return response()->json(['ok' => false, 'message' => 'No eligible agent available.'], 422);
        }

        return response()->json(['ok' => true, 'agent' => $agent]);
    }

    // POST /api/conversations/{conversation}/unassign
    public function unassign(Request $request, int $conversation)
    {
        $conversation = $this->resolveConversationForUser($request, $conversation);
        $this->svc->unassign($conversation);
        return response()->json(['ok' => true]);
    }


    public function transferQueue(Request $request, int $conversation)
    {
        $conversation = $this->resolveConversationForUser($request, $conversation);
        $r = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'reason' => 'required|string',
            'notes' => 'nullable|string'
        ]);

        $departmentId = $r['department_id'];
        $transferReason = $r['reason'];
        $transferNote = $r['notes'] ?? null;
        $tenantId = (int) $request->user()->tenant_id;

        $targetDept = Department::withoutGlobalScope('tenant')
            ->where('id', (int) $departmentId)
            ->where('tenant_id', $tenantId)
            ->first();

        if (! $targetDept) {
            throw new NotFoundHttpException('Department not found for this tenant.');
        }

        // Create OUTBOUND message row (no wamid yet)
        $m = new Message([
            'id'              => (string) Str::ulid(),
            'conversation_id' => $conversation->id,
            'direction'       => 'out',
            'type'            => 'transfer',
            'body'            => $transferNote,
            'send_status'     => 'read',          // queued -> sent -> delivered -> read
            'metadata'        => array_filter([
                'from_agent_id' => $conversation->assigned_to,
                'from_dept_id' => $conversation->department_id,
                'to_dept_id' => (int)$targetDept->id,
                'reason' => $transferReason
            ]),
        ]);

        $this->svc->unassign($conversation);
        $this->routerService->autoAssignToDept($conversation->id, (int) $targetDept->id);
        $m->save();
    
    return response()->json([ $m]);
    }

    private function resolveConversationForUser(Request $request, int $conversationId): Conversation
    {
        $user = $request->user();
        $tenantId = (int) ($user->tenant_id ?? 0);

        $query = Conversation::withoutGlobalScope('tenant')->where('id', $conversationId);
        if (empty($user->is_super_admin)) {
            $query->where('tenant_id', $tenantId);
        }

        $conversation = $query->first();
        if (! $conversation) {
            throw new NotFoundHttpException('Conversation not found for current tenant.');
        }

        // Auto-bind legacy records when tenant was missing.
        if (empty($conversation->tenant_id) && $tenantId > 0) {
            $conversation->tenant_id = $tenantId;
            $conversation->save();
        }

        if (! empty($conversation->assigned_to) && (int) $conversation->assigned_to !== (int) $user->id) {
            if (empty($user->is_admin) && empty($user->is_super_admin)) {
                throw new HttpException(403, "You're not assigned to this conversation.");
            }
        }

        return $conversation;
    }
}
