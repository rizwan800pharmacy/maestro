<?php

namespace App\Services\CRM;

use App\Models\Contact;
use App\Models\ContactOptIn;

class ContactOptInService
{
    public function setOptInStatus(
        int $contactId,
        string $channel,
        bool $isOptedIn,
        ?string $consentText = null,
        ?string $sourceRef = null,
        array $consentMeta = []
    ): ContactOptIn {
        $contact = Contact::query()->findOrFail($contactId);
        $now = now();

        return ContactOptIn::query()->create([
            'contact_id' => $contact->id,
            'channel' => $channel,
            'consent_text' => $consentText ?: ($isOptedIn ? 'Opted in via CRM panel' : 'Opted out via CRM panel'),
            'consented_at' => $now,
            'opt_in_at' => $isOptedIn ? $now : null,
            'opt_out_at' => $isOptedIn ? null : $now,
            'source_ref' => $sourceRef,
            'consent_meta_json' => empty($consentMeta) ? null : $consentMeta,
        ]);
    }
}
