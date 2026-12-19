<?php

namespace App\Jobs;

use App\Models\Conversation;
use App\Services\AssignmentService;
use App\Services\RouterService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\User;


class ReassignIfNoReply implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $conversationId,
        public int $assignedAgentIdSnapshot,
        public int $timeoutSeconds = 120
    ) {
        // Set queue options WITHOUT redeclaring properties
        $this->connection   = 'redis';
        $this->queue        = 'high';     // or 'default'
        $this->afterCommit  = true;       // run after DB commit if dispatched in a txn

        Log::info('ReassignIfNoReply::__construct', [
            'conversation_id'    => $this->conversationId,
            'assigned_snapshot'  => $this->assignedAgentIdSnapshot,
            'timeout'            => $this->timeoutSeconds,
        ]);
    }

    public function handle(RouterService $router, AssignmentService $assigner): void
    {
        Log::info('ReassignIfNoReply::handle start', ['conversation_id' => $this->conversationId]);

        DB::transaction(function () use ($router, $assigner) {
            /** @var Conversation|null $c */
            $c = Conversation::lockForUpdate()->find($this->conversationId);
            if (! $c) {
                Log::info('ReassignIfNoReply: conversation not found', ['id' => $this->conversationId]);
                return;
            }
        
        	// Don't reassign if conversation is resolved
            if (in_array($c->status, ['resolve', 'resolved'])) {
                Log::info('ReassignIfNoReply: conversation is resolved, skipping', [
                    'conversation_id' => $this->conversationId,
                    'status' => $c->status,
                ]);
                return;
            }

            // Still same assignee?
            if ((int)$c->assigned_to !== (int)$this->assignedAgentIdSnapshot) {
                Log::info('ReassignIfNoReply: assignee changed, bail', [
                    'was' => $this->assignedAgentIdSnapshot,
                    'now' => $c->assigned_to,
                ]);
                return;
            }

            // Already replied?
            if (!empty($c->last_agent_reply_at) || $c->last_agent_reply_at instanceof \Carbon\CarbonInterface) {
                Log::info('ReassignIfNoReply: agent replied, bail', ['last_agent_reply_at' => $c->last_agent_reply_at]);
                return;
            }

               // Log::info('ReassignIfNoReply: OUTSIDE', ['last_agent_reply_at' => $c->last_agent_reply_at]);
            // // prevent if agent replied after the customer message that triggered this job
            // if($c->last_customer_message_at && $c->last_agent_reply_at && $c->last_agent_reply_at->greaterThan($c->last_customer_message_at)) {
            //     Log::info('ReassignIfNoReply: agent replied after last customer message, bail', [
            //         'last_customer_message_at' => $c->last_customer_message_at,
            //         'last_agent_reply_at' => $c->last_agent_reply_at,
            //     ]);
            //     return;
            // }

            // assigned_at -> ensure Carbon and compare in UTC with SIGNED diff
            $raw = $c->getAttribute('assigned_at'); // respects casts unless overridden
            $assignedAt = $raw instanceof \Carbon\CarbonInterface ? $raw : ($raw ? Carbon::parse($raw) : null);
            if (! $assignedAt) {
                Log::info('ReassignIfNoReply: no assigned_at, bail');
                return;
            }

            $nowUtc        = now('UTC');
            $assignedAtUtc = (clone $assignedAt)->utc();
            $ageSeconds    = $assignedAtUtc->diffInSeconds($nowUtc, false); // signed

            Log::info('ReassignIfNoReply: timing', [
                'assigned_at_utc' => $assignedAtUtc->toIso8601String(),
                'now_utc'         => $nowUtc->toIso8601String(),
                'age_seconds'     => $ageSeconds,
                'timeout'         => $this->timeoutSeconds,
                'raw_type'        => is_object($raw) ? get_class($raw) : gettype($raw),
            ]);

            // Not yet timed out (or assigned_at is in the future)
            if ($ageSeconds < $this->timeoutSeconds) {
                Log::info('ReassignIfNoReply: not timed out yet, bail');
                return;
            }

            // Pick next agent (pure decision)
            $next = $router->pickNextAgentForConversation(
                departmentId: (int)$c->department_id,
                conversationId: $c->id,
                excludeAgentIds: [$this->assignedAgentIdSnapshot],
            );

            if (! $next) {
                Log::info('ReassignIfNoReply: no eligible next agent, optional reschedule');
                // Optionally reschedule:
                // self::dispatch($c->id, $this->assignedAgentIdSnapshot, $this->timeoutSeconds)
                //     ->delay(now()->addSeconds($this->timeoutSeconds));
                return;
            }

        
        	
				//$nextUser = $next instanceof User ? $next : User::find($next->id);
        		$nextUser = User::find($next->id);
				if (! $nextUser) return;
        
            // Commit the assignment (transactional)
          Log::info('Till here all is well ');
            $assigned = $assigner->assignTo($c, $nextUser, 'no_reply_timeout');
            if (! $assigned) {
                Log::info('ReassignIfNoReply: capacity race lost / commit failed, bail');
                return;
            }

            // Anti ping-pong block
            DB::table('conversation_assignment_blocks')->updateOrInsert(
                ['conversation_id' => $c->id, 'agent_id' => $this->assignedAgentIdSnapshot],
                ['blocked_until' => now()->addMinutes(15)]
            );

            Log::info('ReassignIfNoReply: reassigned', [
                'conversation_id' => $c->id,
                'from'            => $this->assignedAgentIdSnapshot,
                'to'              => $assigned->id,
            ]);

            // Optional: arm a new watchdog for the new assignee
            //self::dispatch($c->id, $assigned->id, $this->timeoutSeconds)->delay(now()->addSeconds($this->timeoutSeconds));
        });

        Log::info('ReassignIfNoReply::handle end', ['conversation_id' => $this->conversationId]);
    }
}
