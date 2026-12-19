<?php

namespace App\Services\CRM;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\CrmLead;
use App\Models\User;

class LeadLinkService
{
    public function __construct(
        private readonly LeadService $leadService,
        private readonly TimelineService $timelineService
    ) {
    }

    public function findOrCreateOpenLeadForConversation(Conversation $conversation, ?User $actor = null): array
    {
        if (empty($conversation->contact_id)) {
            abort(422, 'Conversation does not have a linked contact.');
        }

        $contactQuery = Contact::query()
            ->withoutGlobalScope('tenant')
            ->where('id', (int) $conversation->contact_id);

        if (!empty($conversation->tenant_id)) {
            $contactQuery->where('tenant_id', (int) $conversation->tenant_id);
        }

        $contact = $contactQuery->firstOrFail();

        return $this->findOrCreateOpenLeadForContact(
            contact: $contact,
            conversationId: (int) $conversation->id,
            actor: $actor
        );
    }

    public function findOrCreateOpenLeadForContact(Contact $contact, ?int $conversationId = null, ?User $actor = null): array
    {
        $openLead = CrmLead::query()
            ->with(['contact:id,name,lastname,phone_e164,wa_id', 'stage:id,name,position,is_won,is_lost', 'owner:id,name', 'source:id,name,type'])
            ->where('contact_id', (int) $contact->id)
            ->whereNotIn('status', ['won', 'lost', 'closed'])
            ->orderByDesc('updated_at')
            ->first();

        if ($openLead) {
            $this->timelineService->addEvent(
                contactId: (int) $contact->id,
                type: 'lead_linked',
                payload: [
                    'lead_id' => (int) $openLead->id,
                    'conversation_id' => $conversationId,
                    'mode' => 'reused_open_lead',
                ],
                occurredAt: now(),
                createdBy: $actor?->id ? (int) $actor->id : null
            );

            return ['lead' => $openLead, 'created' => false];
        }

        $contactName = trim(((string) $contact->name) . ' ' . ((string) $contact->lastname));
        $leadTitle = $contactName !== '' ? "WhatsApp Lead - {$contactName}" : 'WhatsApp Lead';

        $created = $this->leadService->create([
            'contact_id' => (int) $contact->id,
            'title' => $leadTitle,
            'status' => 'open',
            'owner_user_id' => $actor?->id,
        ]);

        $this->timelineService->addEvent(
            contactId: (int) $contact->id,
            type: 'lead_created_from_conversation',
            payload: [
                'lead_id' => (int) $created->id,
                'conversation_id' => $conversationId,
            ],
            occurredAt: now(),
            createdBy: $actor?->id ? (int) $actor->id : null
        );

        $this->timelineService->addEvent(
            contactId: (int) $contact->id,
            type: 'lead_linked',
            payload: [
                'lead_id' => (int) $created->id,
                'conversation_id' => $conversationId,
                'mode' => 'created_new_lead',
            ],
            occurredAt: now(),
            createdBy: $actor?->id ? (int) $actor->id : null
        );

        return ['lead' => $created, 'created' => true];
    }
}
