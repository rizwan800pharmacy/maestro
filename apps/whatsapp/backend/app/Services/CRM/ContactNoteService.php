<?php

namespace App\Services\CRM;

use App\Models\Contact;
use App\Models\ContactNote;

class ContactNoteService
{
    public function __construct(
        private readonly TimelineService $timelineService
    ) {
    }

    public function addNote(int $contactId, int $agentId, string $note): ContactNote
    {
        $contact = Contact::query()->findOrFail($contactId);

        $created = ContactNote::query()->create([
            'contact_id' => $contact->id,
            'agent_id' => $agentId,
            'note' => $note,
        ]);

        $this->timelineService->addEvent(
            contactId: (int) $contact->id,
            type: 'note_added',
            payload: [
                'contact_note_id' => $created->id,
                'note' => $created->note,
                'agent_id' => $created->agent_id,
            ],
            occurredAt: $created->created_at ?: now(),
            createdBy: $agentId
        );

        return $created;
    }
}
