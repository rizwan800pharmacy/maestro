<?php

namespace App\Services\AI;

use App\Models\AiSetting;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\FeatureGate;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AiBotService
{
    public function __construct(
        private readonly FeatureGate $featureGate,
        private readonly InternalAiClient $internalAiClient,
        private readonly WhatsAppService $whatsAppService
    ) {
    }

    public function maybeAutoReplyFromInbound(Conversation $conversation, Contact $contact, string $messageText): array
    {
        $tenantId = (int) ($conversation->tenant_id ?? $contact->tenant_id ?? 0);
        if ($tenantId <= 0) {
            return ['handled' => false, 'reason' => 'missing_tenant'];
        }

        if (!$this->featureGate->isEnabled('AI_BOT_CHANNELS', $tenantId)) {
            return ['handled' => false, 'reason' => 'feature_disabled'];
        }

        if (!empty($conversation->assigned_to)) {
            return ['handled' => false, 'reason' => 'already_assigned_to_agent'];
        }

        if ((int) ($conversation->awaiting_dept ?? 0) > 0) {
            return ['handled' => false, 'reason' => 'awaiting_department_selection'];
        }

        $settings = AiSetting::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$settings || !$settings->enabled) {
            return ['handled' => false, 'reason' => 'settings_disabled'];
        }

        $normalizedText = trim($messageText);
        if ($normalizedText === '') {
            return ['handled' => false, 'reason' => 'empty_message'];
        }

        $payload = [
            'tenant_id' => $tenantId,
            'conversation_id' => (int) $conversation->id,
            'contact' => [
                'id' => (int) $contact->id,
                'name' => trim((string) (($contact->name ?? '') . ' ' . ($contact->lastname ?? ''))),
                'phone' => (string) ($contact->phone_e164 ?: $contact->wa_id ?: ''),
            ],
            'message' => $normalizedText,
            'config' => [
                'provider' => $settings->provider,
                'model' => $settings->model,
                'system_prompt' => $settings->system_prompt,
                'business_context' => $settings->business_context,
                'allowed_topics' => $settings->allowed_topics,
                'blocked_topics' => $settings->blocked_topics,
                'confidence_threshold' => (float) $settings->confidence_threshold,
                'max_auto_replies' => (int) $settings->max_auto_replies,
            ],
        ];

        $result = $this->internalAiClient->generateReply($settings, $payload);

        $confidence = is_numeric($result['confidence'] ?? null) ? (float) $result['confidence'] : null;
        $threshold = (float) $settings->confidence_threshold;
        $shouldHandoff = (bool) ($result['handoff'] ?? false);
        if ($settings->handoff_on_low_confidence && $confidence !== null && $confidence < $threshold) {
            $shouldHandoff = true;
            $result['reason'] = $result['reason'] ?? 'low_confidence';
        }

        $replyText = trim((string) ($result['reply'] ?? ''));
        if ($replyText === '') {
            $shouldHandoff = true;
            $result['reason'] = $result['reason'] ?? 'empty_reply';
        }

        if ($shouldHandoff) {
            $this->storeRun(
                tenantId: $tenantId,
                conversationId: (int) $conversation->id,
                contactId: (int) $contact->id,
                model: $settings->model,
                status: 'handoff',
                inputText: $normalizedText,
                outputText: $replyText !== '' ? $replyText : null,
                confidence: $confidence,
                handoffReason: (string) ($result['reason'] ?? 'handoff'),
                latencyMs: isset($result['latency_ms']) ? (int) $result['latency_ms'] : null,
                errorMessage: isset($result['error']) ? (string) $result['error'] : null
            );

            return ['handled' => false, 'handoff' => true, 'reason' => (string) ($result['reason'] ?? 'handoff')];
        }

        // Re-check latest conversation state before sending. This prevents race conditions
        // where interactive routing or agent assignment happened while AI inference was running.
        $latestConversation = Conversation::query()
            ->withoutGlobalScope('tenant')
            ->find((int) $conversation->id);
        if (!$latestConversation) {
            return ['handled' => false, 'reason' => 'conversation_not_found_after_inference'];
        }
        if ((int) ($latestConversation->awaiting_dept ?? 0) > 0) {
            $this->storeRun(
                tenantId: $tenantId,
                conversationId: (int) $latestConversation->id,
                contactId: (int) $contact->id,
                model: $settings->model,
                status: 'handoff',
                inputText: $normalizedText,
                outputText: $replyText,
                confidence: $confidence,
                handoffReason: 'interactive_menu_active',
                latencyMs: isset($result['latency_ms']) ? (int) $result['latency_ms'] : null,
                errorMessage: null
            );

            return ['handled' => false, 'handoff' => true, 'reason' => 'interactive_menu_active'];
        }
        if (!empty($latestConversation->assigned_to)) {
            $this->storeRun(
                tenantId: $tenantId,
                conversationId: (int) $latestConversation->id,
                contactId: (int) $contact->id,
                model: $settings->model,
                status: 'handoff',
                inputText: $normalizedText,
                outputText: $replyText,
                confidence: $confidence,
                handoffReason: 'assigned_to_agent_during_inference',
                latencyMs: isset($result['latency_ms']) ? (int) $result['latency_ms'] : null,
                errorMessage: null
            );

            return ['handled' => false, 'handoff' => true, 'reason' => 'assigned_to_agent_during_inference'];
        }

        $to = (string) ($contact->phone_e164 ?: $contact->wa_id ?: '');
        if ($to === '') {
            return ['handled' => false, 'reason' => 'missing_contact_number'];
        }

        $this->whatsAppService->sendText($to, $replyText);

        $message = new Message([
            'id' => (string) Str::ulid(),
            'tenant_id' => $tenantId,
            'conversation_id' => $conversation->id,
            'direction' => 'out',
            'type' => 'text',
            'body' => $replyText,
            'send_status' => 'sent',
            'sent_at' => now(),
            'metadata' => [
                'ai_bot' => [
                    'provider' => $settings->provider,
                    'model' => $settings->model,
                    'confidence' => $confidence,
                    'reason' => $result['reason'] ?? null,
                ],
            ],
        ]);
        $message->save();

        $conversation->last_agent_reply_at = now();
        $conversation->last_message_at = now();
        $conversation->save();

        $this->storeRun(
            tenantId: $tenantId,
            conversationId: (int) $conversation->id,
            contactId: (int) $contact->id,
            model: $settings->model,
            status: 'success',
            inputText: $normalizedText,
            outputText: $replyText,
            confidence: $confidence,
            handoffReason: null,
            latencyMs: isset($result['latency_ms']) ? (int) $result['latency_ms'] : null,
            errorMessage: null
        );

        return ['handled' => true];
    }

    private function storeRun(
        int $tenantId,
        int $conversationId,
        int $contactId,
        ?string $model,
        string $status,
        ?string $inputText,
        ?string $outputText,
        ?float $confidence,
        ?string $handoffReason,
        ?int $latencyMs,
        ?string $errorMessage
    ): void {
        DB::connection('mysql')->table('ai_runs')->insert([
            'tenant_id' => $tenantId,
            'conversation_id' => $conversationId > 0 ? $conversationId : null,
            'contact_id' => $contactId > 0 ? $contactId : null,
            'provider' => 'internal',
            'model' => $model,
            'task' => 'bot_reply',
            'status' => $status,
            'confidence' => $confidence,
            'input_text' => $inputText,
            'output_text' => $outputText,
            'handoff_reason' => $handoffReason,
            'latency_ms' => $latencyMs,
            'error_message' => $errorMessage,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
