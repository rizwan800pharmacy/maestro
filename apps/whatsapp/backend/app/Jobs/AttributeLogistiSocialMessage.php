<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class AttributeLogistiSocialMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries = 5;
    public array $backoff = [5, 15, 30, 60];
    public function __construct(public int $tenantId, public int $conversationId, public string $phone, public string $reference) {}

    public function handle(): void
    {
        $record = DB::table('whatsapp_intake_workflow_states')->where('tenant_id', $this->tenantId)->where('conversation_id', $this->conversationId)->orderByDesc('updated_at')->first();
        $state = $record ? (json_decode($record->state, true) ?: []) : [];
        // A new conversation can receive the reference before a department is selected.
        // The message stays in history and intake will process it once a lead exists.
        if (empty($state['lead_id']) || empty($state['session_id'])) return;
        Http::timeout(10)->withHeaders(['X-Support-Integration-Token' => config('services.logisti.integration_token')])->post(rtrim((string) config('services.logisti.identity_url'), '/').'/api/v1/integrations/support/leads', [
            'phone' => $this->phone, 'source' => 'whatsapp', 'integration_key' => "whatsapp:{$this->tenantId}:{$this->conversationId}:{$state['session_id']}", 'attribution' => ['social_post_token' => $this->reference],
        ])->throw();
    }
}
