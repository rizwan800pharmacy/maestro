<?php

namespace App\Services\CRM;

use App\Models\Contact;
use App\Models\Conversation;

class ContactIdentityService
{
    public function __construct(
        private readonly ContactService $contactService
    ) {
    }

    public function resolveOrCreate(?string $waId = null, ?string $phoneE164 = null, array $attributes = []): ?Contact
    {
        $waId = $this->normalizeIdentifier($waId);
        $phoneE164 = $this->normalizeIdentifier($phoneE164);

        if (!$waId && !$phoneE164) {
            return null;
        }

        $contact = Contact::query()
            ->where(function ($query) use ($waId, $phoneE164) {
                if ($waId) {
                    $query->orWhere('wa_id', $waId);
                }
                if ($phoneE164) {
                    $query->orWhere('phone_e164', $phoneE164);
                }
            })
            ->first();

        if ($contact) {
            return $contact;
        }

        $payload = $attributes;
        if ($waId) {
            $payload['wa_id'] = $waId;
        }
        if ($phoneE164) {
            $payload['phone_e164'] = $phoneE164;
        }
        $payload['locale'] = $payload['locale'] ?? 'en';

        if (!empty($payload['wa_id'])) {
            return $this->contactService->findOrCreateByWhatsAppId((string) $payload['wa_id'], $payload);
        }

        return $this->contactService->create($payload);
    }

    public function ensureConversationContact(
        Conversation $conversation,
        ?string $waId = null,
        ?string $phoneE164 = null,
        array $attributes = []
    ): ?Contact {
        if (!empty($conversation->contact_id)) {
            return Contact::query()->find((int) $conversation->contact_id);
        }

        $contact = $this->resolveOrCreate($waId, $phoneE164, $attributes);
        if (!$contact) {
            return null;
        }

        $conversation->contact_id = (int) $contact->id;
        $conversation->save();

        return $contact;
    }

    private function normalizeIdentifier(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $normalized = preg_replace('/[^\d\+]/', '', $value) ?: '';
        return $normalized !== '' ? $normalized : null;
    }
}

