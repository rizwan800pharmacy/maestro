<?php
/*
namespace App\Services;

use Illuminate\Support\Facades\DB;

class RouterService
{
    public function departmentIdFor(string $routeKey): ?int
    {
        return DB::table('routing_rules')->where('route_key', $routeKey)->value('department_id');
    }

    public function autoAssignToDept(int $conversationId, int $departmentId): void
    {
        // pick first online agent with capacity in that dept
        $agentId = DB::table('users')
            ->where('department_id', $departmentId)
            ->where('presence', 'online')
            ->orderBy('id')
            ->value('id');

        DB::transaction(function () use ($conversationId, $departmentId, $agentId) {
            $conv = DB::table('conversations')->lockForUpdate()->where('id',$conversationId)->first();
            if (!$conv) return;
            DB::table('conversations')->where('id',$conversationId)->update([
                'department_id' => $departmentId,
                'assigned_to'   => $agentId,
                'updated_at'    => now(),
            ]);
            // optional: insert into conversation_participants as owner
            if ($agentId) {
                DB::table('conversation_participants')->updateOrInsert(
                    ['conversation_id'=>$conversationId,'user_id'=>$agentId],
                    ['role'=>'owner','joined_at'=>now(),'updated_at'=>now(),'created_at'=>now()]
                );
            }
        });
    }
}
*/

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Services\Tenancy\TenantContext;



class RouterService
{
    public function __construct(
        private readonly TenantContext $tenantContext
    ) {
    }

    public function departmentIdFor(string $routeKey): ?int
    {
        return DB::table('routing_rules')
            ->when($this->tenantContext->tenantId(), fn ($q) => $q->where('tenant_id', $this->tenantContext->tenantId()))
            ->where('route_key', $routeKey)
            ->value('department_id');
    }

    /**
     * Round-robin assignment within a department, capacity-aware.
     * - Picks next online agent with available capacity (open/awaiting < capacity_limit)
     * - Uses assignment_cursors(department_id -> last_user_id) to rotate fairly
     * - Safe under concurrency via FOR UPDATE locks
     */
    public function autoAssignToDept(int $conversationId, int $departmentId): void
    {
        DB::transaction(function () use ($conversationId, $departmentId) {
            // Lock the conversation row first
            $conv = DB::table('conversations')->where('id', $conversationId)->lockForUpdate()->first();
            if (! $conv) {
                return;
            }

            // If already assigned, nothing to do. Still ensure department.
            if (is_null($conv->department_id) || (int)$conv->department_id !== (int)$departmentId) {
                DB::table('conversations')->where('id', $conversationId)->update([
                    'department_id' => $departmentId,
                    'updated_at'    => now(),
                ]);
                // refresh in-memory snapshot minimally
                $conv->department_id = $departmentId;
            }
            if (! empty($conv->assigned_to)) {
                return;
            }

            // Build subquery: open/awaiting load per agent
            $openLoadSub = DB::table('conversations')
                ->select('assigned_to', DB::raw('COUNT(*) as open_load'))
                ->whereIn('status', ['open', 'awaiting'])
                ->groupBy('assigned_to');

            // Eligible agents in department with capacity
            $eligible = DB::table('users as u')
                ->leftJoinSub($openLoadSub, 'c', 'c.assigned_to', '=', 'u.id')
                ->where('u.department_id', $departmentId)
                ->when(($conv->conversation_language ?? null) === 'ar', fn ($q) => $q->where('u.speaks_arabic', true))
                ->where('u.presence', 'online')
        		->whereIn('u.mode', ['in','both'])
                ->where('u.capacity_limit', '>', 0)
                ->select('u.id', 'u.capacity_limit', DB::raw('COALESCE(c.open_load, 0) as open_load'))
                ->whereRaw('COALESCE(c.open_load, 0) < u.capacity_limit')  // capacity check
                ->orderBy('u.id')                                          // stable ordering
                ->get();

            if ($eligible->isEmpty()) {
                Log::info('RR assign: no eligible agents', ['dept' => $departmentId, 'conv' => $conversationId]);
                return;
            }

            // Lock/obtain the cursor row for this department
            $cursor = DB::table('assignment_cursors')
                ->where('department_id', $departmentId)
                ->lockForUpdate()
                ->first();

            $lastUserId = $cursor->last_user_id ?? null;

            // Choose "next" agent after lastUserId; wrap if needed
            $chosen = null;
            if ($lastUserId) {
                foreach ($eligible as $a) {
                    if ($a->id > $lastUserId) { $chosen = $a; break; }
                }
                if (! $chosen) {
                    $chosen = $eligible->first();
                }
            } else {
                $chosen = $eligible->first();
            }

            // Assign the conversation
            DB::table('conversations')->where('id', $conversationId)->update([
                'assigned_to' => $chosen->id,
                'updated_at'  => now(),
            ]);

            // Upsert cursor row
            DB::table('assignment_cursors')->updateOrInsert(
                ['department_id' => $departmentId],
                ['last_user_id'  => $chosen->id, 'updated_at' => now(), 'created_at' => now()]
            );

            // Track ownership in participants (optional but useful)
            DB::table('conversation_participants')->updateOrInsert(
                ['conversation_id' => $conversationId, 'user_id' => $chosen->id],
                ['role' => 'owner', 'joined_at' => now(), 'updated_at' => now(), 'created_at' => now()]
            );


            // $contact = DB::table('contacts')->where('id', $conv->contact_id)->first();
            // $from = $contact ? $contact->wa_id : null;
            // if ($from) {
            //     $agent = User::find($chosen->id);
            //     app(\App\Services\WhatsAppService::class)
            //             ->sendText($from, "Hello, my name is “".$agent->name."”, I’ll be assisting you for today");
            // }
        
            Log::info('RR assign: assigned', [
                'dept' => $departmentId,
                'conv' => $conversationId,
                'user' => $chosen->id,
            ]);
        });


//         // Send greeting message AFTER transaction commits (outside DB transaction to avoid delays)
//         DB::afterCommit(function () use ($conversationId, $departmentId) {
//             try {
//                 // Get conversation with contact
//                 $conv = DB::table('conversations')->where('id', $conversationId)->first();
//                 if (!$conv || !$conv->assigned_to) {
//                     return;
//                 }

//                 // Get contact's WhatsApp ID
//                 $contact = DB::table('contacts')->where('id', $conv->contact_id)->first();
//                 if (!$contact || !$contact->wa_id) {
//                     Log::warning('RouterService: Cannot send greeting, no contact wa_id', [
//                         'conversation_id' => $conversationId,
//                         'contact_id' => $conv->contact_id
//                     ]);
//                     return;
//                 }

//                 // Get agent's name
//                 $agent = User::find($conv->assigned_to);
//                 if (!$agent) {
//                     Log::warning('RouterService: Agent not found for greeting', [
//                         'agent_id' => $conv->assigned_to
//                     ]);
//                     return;
//                 }

//                 // Send greeting message
//                 $message = "Hello! My name is *{$agent->name}*, I'll be assisting you today. 😊";

//                 app(\App\Services\WhatsAppService::class)->sendText($contact->wa_id, $message);

//                 Log::info('RouterService: Sent agent introduction', [
//                     'conversation_id' => $conversationId,
//                     'agent' => $agent->name,
//                     'customer' => $contact->wa_id
//                 ]);

//             } catch (\Exception $e) {
//                 Log::error('RouterService: Failed to send agent greeting', [
//                     'conversation_id' => $conversationId,
//                     'error' => $e->getMessage(),
//                     'trace' => $e->getTraceAsString()
//                 ]);
//             }
//         });
    
    
    }



/**
 * Pick the next agent from the SAME department (online-only), capacity-aware.
 *
 * @param int   $departmentId     Department to restrict to (strict match).
 * @param int   $conversationId   Conversation for blocklist scoping.
 * @param array $excludeAgentIds  Agent IDs to exclude (e.g., current assignee).
 * @return object|null            Row from users (id, ...), or null if none eligible.
 */
public function pickNextAgentForConversation(int $departmentId, int $conversationId, array $excludeAgentIds = []): ?User
{


	/*
	    $dept = Department::find($departmentId);
    if (!$dept) return null;

    if (!$dept->isOpenAt()) {
        Log::info('Router: department closed; no auto-assign', [
            'department_id' => $departmentId,
            'tz' => $dept->timezone,
        ]);
        return null; 
    }
    */


    $conversation = DB::table('conversations')->where('id', $conversationId)->first(['tenant_id', 'conversation_language']);
    if (! $conversation) return null;

    // subquery for open counts
    $openSub = DB::table('conversations')
        ->select('assigned_to', DB::raw('COUNT(*) as open_cnt'))
        ->where('status', 'open')
        ->groupBy('assigned_to');

    return User::query()
        // NOTE: use the true table name here (not alias) so Eloquent hydrates a User
        ->leftJoinSub($openSub, 'open', 'open.assigned_to', '=', 'users.id')
        ->leftJoin('conversation_assignment_blocks as b', function ($j) use ($conversationId) {
            $j->on('b.agent_id', '=', 'users.id')
              ->where('b.conversation_id', '=', $conversationId);
        })

        // strict department match; remove if you want null = global agents
        ->where('users.department_id', $departmentId)
        ->where('users.tenant_id', $conversation->tenant_id)
        ->when($conversation->conversation_language === 'ar', fn ($q) => $q->where('users.speaks_arabic', true))

        // eligibility
        ->where('users.presence', 'online')
        ->where('users.last_seen_at', '>=', now()->subMinutes(5))
        ->whereIn('users.mode', ['in','both'])
        ->where('users.is_supervisor', 0)
        ->where(function ($q) {
            $q->whereNull('b.blocked_until')
              ->orWhere('b.blocked_until', '<', now());
        })
        ->when(!empty($excludeAgentIds), fn ($q) => $q->whereNotIn('users.id', $excludeAgentIds))

        // capacity gate
        ->whereRaw('COALESCE(open.open_cnt, 0) < COALESCE(users.capacity_limit, 2147483647)')

        // order: least load → oldest last_assigned_at → lowest id
        ->select('users.*', DB::raw('COALESCE(open.open_cnt,0) as open_cnt'))
        ->orderBy('open_cnt')
        ->orderByRaw("COALESCE(users.last_assigned_at, '1970-01-01 00:00:00')")
        ->orderBy('users.id')
        ->first();
}

}
