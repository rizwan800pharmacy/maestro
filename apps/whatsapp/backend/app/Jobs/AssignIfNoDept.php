<?php

namespace App\Jobs;

use App\Http\Controllers\WaSendController;
use App\Models\Conversation;
use App\Models\Department;
use App\Models\User;
use App\Services\AssignmentService;
use App\Services\RouterService;
use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AssignIfNoDept implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public int $conversationId,
        public int $timeoutSeconds = 60
    ) {
        // Set queue options WITHOUT redeclaring properties
        $this->connection   = 'redis';
        $this->queue        = 'high';     // or 'default'
        $this->afterCommit  = true;       // run after DB commit if dispatched in a txn

        Log::info('AssignIfNoDept::__construct', [
            'conversation_id'    => $this->conversationId,
            'timeout'            => $this->timeoutSeconds,
        ]);
    }

    /**
     * Execute the job.
     */
    public function handle(RouterService $router, AssignmentService $assigner, WhatsAppService $whatsAppService): void
    {
        Log::info('AssignIfNoDept::handle start', ['conversation_id' => $this->conversationId]);

        DB::transaction(function () use ($router, $assigner, $whatsAppService) {
            $c = Conversation::lockForUpdate()->find($this->conversationId);
            if (! $c) {
                Log::info('AssignIfNoDept: conversation not found', ['id' => $this->conversationId]);
                return;
            }

            // Already assigned dept ?
            if ((int)$c->department_id || !(int)$c->awaiting_dept) {
                Log::info('AssignIfNoDept: already assigned to dept', [
                    'was' => $this->conversationId,
                    'dept' => $c->department_id,
                    'assigned_to' => $c->assigned_to,
                ]);
                return;
            }

            $dept = Department::where('is_dummy', 0)->where('is_active', 1)->where('is_default', 1)->first();
            if(!$dept) {
                Log::warning("No default department found to assign awaiting conversations.");
                return;
            }

            $candidate = $router->pickNextAgentForConversation($dept->id, $c->id, []);
            $agent = $candidate instanceof User ? $candidate : ($candidate?->id ? User::find($candidate->id) : null);
            $from = $c->contact->wa_id ?? null;

            if (!$agent) {
                $whatsAppService->sendText($from, "All agents in {$dept->name} are currently busy. Please choose another department:");
                app(WaSendController::class)->interactiveListAuto(new Request(['conversation_id' => $c->id]));
                Log::info('AssignIfNoDept: no agent available in dept', [
                    'dept_id' => $dept->id,
                    'dept_name' => $dept->name,
                ]);
                // Optionally notify the user here about unavailability
                return;
            } else {
                $assigned = $assigner->assignTo($c, $agent, 'dept_select_timeout', $dept->id);
                if($assigned) {
                    $c->awaiting_dept = 0;
                    $c->save();
                    app(\App\Services\AssignmentOrchestrator::class)->initialAutoAssignByIds($c->id, $dept->id);
                    $whatsAppService->sendText($from, "Connected to {$dept->name}. An agent will reply shortly.");
                    app(\App\Services\WhatsAppService::class)
                            ->sendText($from, "Hello, my name is ".$agent->name.", I’ll be assisting you for today");
                    Log::info('AssignIfNoDept: assigned to dept/agent', [
                        'dept_id' => $dept->id,
                        'dept_name' => $dept->name,
                        'agent_id' => $agent->id,
                        'agent_name' => $agent->name,
                    ]);
                }
            }

        });

        Log::info('AssignIfNoDept::handle end', ['conversation_id' => $this->conversationId]);
    }
}
