<?php
//new from rizwan
namespace App\Services;

use App\Jobs\ReassignIfNoReply;
use App\Models\Conversation;
use App\Services\CRM\TimelineService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


class AssignmentOrchestrator
{
    public function __construct(
        private AssignmentService $assigner,   // <-- your existing class (from your paste)
        private RouterService $router,          // for “next agent” when reassigning
        private TimelineService $timelineService
    ) {}

    /** Use when you only have IDs (eg. afterCommit in controller) */
    public function initialAutoAssignByIds(int $conversationId, int $deptId): void
    {
        if (! $c = Conversation::find($conversationId)) return;
        $this->initialAutoAssign($c, $deptId);
    }

    /** First assignment: call existing assigner, then timestamps + log + watchdog */
    public function initialAutoAssign(Conversation $c, int $deptId): void
    {
        // Don’t double-assign
        // if (!empty($c->assigned_to) && !empty($c->assigned_at)) return;

        DB::transaction(function () use ($c, $deptId) {
            // Ensure department
            if (empty($c->department_id)) {
                $c->department_id = $deptId;
                $c->save();
            }
        

            // Use EXISTING AssignmentService to pick & assign
            $agent = $this->router->autoAssignToDept($c->id, $c->department_id);
            /*if (! $agent) {
                // nobody online/capacity — just stop
                return;
            }*/

            // Add workflow timestamps
            $c->assigned_at = now();
            //$c->last_agent_reply_at = null;
            $c->save();
        
        
 			$c = Conversation::find($c->id);
        
            // Audit log
            DB::table('conversation_assignment_logs')->insert([
                'conversation_id' => $c->id,
                'from_agent_id'   => null,
                'to_agent_id'     => $c->assigned_to,
                'department_id'   => $c->department_id,
                'reason'          => 'initial',
                'meta'            => json_encode([]),
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            if (!empty($c->contact_id)) {
                $this->timelineService->addEvent(
                    contactId: (int) $c->contact_id,
                    type: 'conversation_assigned',
                    payload: [
                        'conversation_id' => $c->id,
                        'from_agent_id' => null,
                        'to_agent_id' => $c->assigned_to,
                        'department_id' => $c->department_id,
                        'reason' => 'initial',
                    ],
                    occurredAt: now(),
                    createdBy: $c->assigned_to ? (int) $c->assigned_to : null
                );
            }

            // Watchdog (2 min, configurable)
            $timeout = (int) config('wa.assign_timeout', 120);
        
        	
			Log::info('Job created for converstaion id: {c} for agent {agent_id} with timeout {timeout}', ['c' => $c->id, 'agent_id' => $c->assigned_to, 'timeout' => $timeout]);

        
            // Synchronous queues cannot honour delays. Do not send this optional
            // watchdog to Redis when the installation has no Redis worker: a
            // failed after-commit callback prevents subsequent media downloads.
            if (config('queue.default') !== 'sync' && $c->assigned_to) {
                ReassignIfNoReply::dispatch($c->id, $c->assigned_to, $timeout)
                    ->onConnection(config('queue.default'))
                    ->delay(now()->addSeconds($timeout));
            }
        });
    }

    /** Optional: when agent replies, stop the watchdog by marking reply time */
    public function markAgentReply(Conversation $c, int $agentId): void
    {
        if ((int)$c->assigned_to === (int)$agentId) {
            $c->last_agent_reply_at = now();
            $c->save();
        }
    }
}
