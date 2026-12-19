<?php

namespace App\Services\CRM;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\CrmTimelineEvent;
use App\Models\Message;

class TimelineService
{
    public function __construct(
        private readonly ContactIdentityService $contactIdentityService
    ) {
    }

    public function addEvent(
        int $contactId,
        string $type,
        array $payload = [],
        mixed $occurredAt = null,
        ?int $createdBy = null
    ): CrmTimelineEvent {
        $contact = Contact::query()
            ->withoutGlobalScope('tenant')
            ->where('id', $contactId)
            ->firstOrFail();

        return CrmTimelineEvent::query()->create([
            'tenant_id' => $contact->tenant_id,
            'contact_id' => $contactId,
            'type' => $type,
            'payload_json' => $payload,
            'occurred_at' => $occurredAt ?: now(),
            'created_by' => $createdBy,
        ]);
    }

    public function recordMessageEvent(Message $message): ?CrmTimelineEvent
    {
        $contactId = $this->resolveContactIdFromMessage($message);
        if (!$contactId) {
            return null;
        }

        return $this->addEvent(
            contactId: $contactId,
            type: $message->direction === 'in' ? 'whatsapp_message_received' : 'whatsapp_message_sent',
            payload: [
                'message_id' => $message->id,
                'conversation_id' => $message->conversation_id,
                'direction' => $message->direction,
                'message_type' => $message->type,
                'body' => $message->body,
                'wamid' => $message->wamid,
            ],
            occurredAt: $message->whatsapp_timestamp ?: $message->created_at ?: now()
        );
    }

    private function resolveContactIdFromMessage(Message $message): ?int
    {
        $conversation = $message->relationLoaded('conversation')
            ? $message->conversation
            : Conversation::query()->find($message->conversation_id);

        if (!$conversation) {
            return null;
        }

        if (!empty($conversation->contact_id)) {
            return (int) $conversation->contact_id;
        }

        $candidate = $this->extractPhoneOrWaId($message);
        if (!$candidate) {
            return null;
        }

        $contact = $this->contactIdentityService->ensureConversationContact(
            conversation: $conversation,
            waId: $candidate,
            phoneE164: $candidate,
            attributes: ['locale' => 'en']
        );
        if (!$contact) {
            return null;
        }

        return (int) $contact->id;
    }

    private function extractPhoneOrWaId(Message $message): ?string
    {
        $metadata = is_array($message->metadata) ? $message->metadata : [];
        $candidates = [
            data_get($metadata, 'from'),
            data_get($metadata, 'to'),
            data_get($metadata, 'wa_id'),
            data_get($metadata, 'phone'),
            data_get($metadata, 'phone_e164'),
        ];

        foreach ($candidates as $candidate) {
            $normalized = trim((string) $candidate);
            if ($normalized === '') {
                continue;
            }

            $normalized = preg_replace('/[^\d\+]/', '', $normalized) ?: '';
            if (preg_match('/^\+?\d{6,20}$/', $normalized)) {
                return $normalized;
            }
        }

        return null;
    }
}
