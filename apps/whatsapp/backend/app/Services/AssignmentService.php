<?php
namespace App\Services;

use App\Models\User;
use App\Models\Conversation;
use Illuminate\Support\Facades\DB;
use App\Models\AssignmentHistory;
use App\Models\Message;
use Illuminate\Support\Str;


class AssignmentService
{
    /**
     * Pick the best agent for a department (or global if null).
     * Fairness: lowest open count, then oldest last_assigned_at, then lowest id.
     */
    public function pickAgent(?int $departmentId = null): ?User
    {
        $openSub = DB::table('conversations')
            ->select('assigned_to', DB::raw('COUNT(*) as open_cnt'))
            ->where('status', 'open')
            ->groupBy('assigned_to');

        $q = User::query()
            ->select('users.*', DB::raw('COALESCE(open.open_cnt,0) as open_cnt'))
            ->leftJoinSub($openSub, 'open', 'open.assigned_to', '=', 'users.id')
            ->where('users.presence', 'online')
            ->where('users.last_seen_at', '>=', now()->subMinutes(5))
            ->where('users.is_supervisor', 0);

        if ($departmentId) {
            $q->where(function ($qq) use ($departmentId) {
                $qq->whereNull('users.department_id')
                   ->orWhere('users.department_id', $departmentId);
            });
        }

        $q->whereRaw('COALESCE(open.open_cnt,0) < users.capacity_limit')
          ->orderBy('open_cnt')
          ->orderByRaw('COALESCE(users.last_assigned_at, "1970-01-01")')
          ->orderBy('users.id');

        return $q->first();
    }

    /** Assign (or transfer) to a specific agent or auto-pick one */
    public function assign(Conversation $conv, ?int $userId = null, ?string $notes = null, ?int $depratmentId = null, ?bool $autoReAssigned = false): ?User // Thishan - added $notes , ?int $depratmentId = null
    {
        return DB::transaction(function () use ($conv, $userId, $notes, $depratmentId, $autoReAssigned) { // Thishan - added $notes
            $conv = Conversation::lockForUpdate()->find($conv->id);
            if (! $conv) return null;

            $agent = $userId ? User::find($userId) : $this->pickAgent($conv->department_id);
            if (! $agent) return null;

            // Capacity re-check under lock
            $openCnt = Conversation::where('assigned_to', $agent->id)
                ->where('status','open')->count();
            if ($openCnt >= $agent->capacity_limit) return null;

	        // Thishan
            // $history = new AssignmentHistory([
            //     'conversation_id' => $conv->id,
            //     'assigned_from' => $conv->assigned_to,
            //     'assigned_to' => $agent->id,
            //     'notes' => $notes
            // ]);



            // Create OUTBOUND message row (no wamid yet)
            $m = new Message([
                'id'              => (string) Str::ulid(),
                'conversation_id' => $conv->id,
                'direction'       => 'out',
                'type'            => 'assignment',
                'body'            => $notes,
                'send_status'     => 'read',          // queued -> sent -> delivered -> read
                'metadata'        => array_filter([
                    'department_id' => $conv->department_id,
                    'to_department_id' => $depratmentId ?? "",
                    'assigned_from_id' => $conv->assigned_to,
                    'assigned_to_id' => (int)$userId,
                	'reassigned' => $autoReAssigned
                ]),
            ]);

        	if($depratmentId) {
        		$conv->department_id = $depratmentId;
            }
            $conv->assigned_to = $agent->id;
           // Reopen conversation if it was awaiting or resolved
            if (in_array($conv->status, ['awaiting', 'resolve', 'resolved'])) {
                $conv->status = 'open';
            }
            $conv->save();

            $agent->last_assigned_at = now();
            $agent->save();
        
        	// Thishan
            // $history->save();

            // $history->save();
            $m->save();

            return $agent;
        });
    }

    /** Remove owner (back to queue) */
    public function unassign(Conversation $conv): void
    {
        $conv->assigned_to = null;
        if ($conv->status !== 'resolve') $conv->status = 'awaiting';
        $conv->save();
    }

    /** Auto-assign only if not assigned / awaiting */
    public function autoAssignIfNeeded(Conversation $conv): ?User
    {
        if (! $conv->assigned_to || $conv->status === 'awaiting') {
            return $this->assign($conv);
        }
        return null;
    }

// in AssignmentService
public function pickList(?int $departmentId = null)
{
    $openSub = DB::table('conversations')
        ->select('assigned_to', DB::raw('COUNT(*) as open_cnt'))
        ->where('status','open')
        ->groupBy('assigned_to');

    $q = User::query()
        ->select('users.id','users.name','users.department_id','users.capacity_limit',
                 'users.presence','users.last_assigned_at', DB::raw('COALESCE(open.open_cnt,0) as open_cnt'))
        ->leftJoinSub($openSub,'open','open.assigned_to','=','users.id')
        ->where('users.presence','online')
        ->where('users.last_seen_at', '>=', now()->subMinutes(5))
        ->where('users.is_supervisor',0);

    if ($departmentId) {
        $q->where(function ($qq) use ($departmentId) {
            $qq->whereNull('users.department_id')
               ->orWhere('users.department_id', $departmentId);
        });
    }

    return $q->orderBy('open_cnt')
             ->orderByRaw('COALESCE(users.last_assigned_at, "1970-01-01")')
             ->orderBy('users.id')
             ->get();
}



public function assignTo(Conversation $conv, User $agent, string $reason = 'manual', ?int $toDepartmentId = null): ?User
{
    return DB::transaction(function () use ($conv, $agent, $reason, $toDepartmentId) {
        $conv = Conversation::lockForUpdate()->find($conv->id);
        if (! $conv) return null;

        // capacity re-check under lock
        $openCnt = Conversation::where('assigned_to', $agent->id)
            ->where('status', 'open')
            ->count();
        if ($openCnt >= (int)($agent->capacity_limit ?? PHP_INT_MAX)) {
            return null;
        }

        $fromId = $conv->assigned_to;

        if ($toDepartmentId) {
            $conv->department_id = $toDepartmentId;
        }
        $conv->assigned_to = $agent->id;
        $conv->assigned_at = now();            // <<< important: stamp the assignment time here
        if ($conv->status === 'awaiting') {
            $conv->status = 'open';
        }
        $conv->save();

        $agent->last_assigned_at = now();
        $agent->save();

        // system log/message (optional)
        Message::create([
            'id'              => (string) Str::ulid(),
            'conversation_id' => $conv->id,
            'direction'       => 'out',
            'type'            => 'assignment',
            'body'            => $reason,
            'metadata'        => array_filter([
                'department_id'     => $conv->department_id,
                'to_department_id'  => $toDepartmentId,
                'assigned_from_id'  => $fromId,
                'assigned_to_id'    => $agent->id,
            ]),
        ]);

        return $agent;
    });
}


    public function resumeFromResolved(Conversation &$conversation, int $departmentId, ?int $agentId = null, ?string $note = null)
    {
        if("resolve"===$conversation->status) {
            $m = new Message([
                'id'              => (string) Str::ulid(),
                'conversation_id' => $conversation->id,
                'direction'       => 'out',
                'type'            => 'initiate',
                'body'            => $note,
                'send_status'     => 'delivered',          // queued -> sent -> delivered -> read
                'metadata'        => array_filter([
                    'from_agent_id' => $conversation->assigned_to,
                    'from_dept_id'  => $conversation->department_id,
                    'to_dept_id'    => (int)$departmentId,
                    'to_agent_id'   => $agentId
                ]),
            ]);

            $conversation->status = "open";
            $conversation->department_id = $departmentId;
            $conversation->assigned_to = $agentId;
            $conversation->save();

            $m->save();
        }
    }

}
