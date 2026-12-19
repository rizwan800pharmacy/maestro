<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\ContactOptIn;
use App\Services\CRM\ContactOptInService;
use Illuminate\Http\Request;

class ContactOptInController extends Controller
{
    public function __construct(
        private readonly ContactOptInService $contactOptInService
    ) {
    }

    public function index(Request $request, string $contactId)
    {
        $this->authorize('viewAny', ContactOptIn::class);

        $perPage = (int) $request->query('per_page', 100);
        $contact = Contact::query()->findOrFail($contactId);

        $optIns = ContactOptIn::query()
            ->where('contact_id', $contact->id)
            ->orderByDesc('consented_at')
            ->paginate($perPage);

        return $optIns->through(function (ContactOptIn $optIn) {
            return [
                'id' => $optIn->id,
                'contact_id' => $optIn->contact_id,
                'channel' => $optIn->channel,
                'consent_text' => $optIn->consent_text,
                'consented_at' => $optIn->consented_at,
                'opt_in_at' => $optIn->opt_in_at,
                'opt_out_at' => $optIn->opt_out_at,
                'source_ref' => $optIn->source_ref,
                'consent_meta_json' => $optIn->consent_meta_json,
            ];
        });
    }

    public function store(Request $request, string $contactId)
    {
        $this->authorize('create', ContactOptIn::class);

        $validated = $request->validate([
            'channel' => 'required|string|in:whatsapp,sms,email,website,app,ivr,in_person,click_to_chat',
            'opted_in' => 'required|boolean',
            'consent_text' => 'nullable|string',
            'source_ref' => 'nullable|string|max:191',
            'consent_meta_json' => 'nullable|array',
        ]);

        $optIn = $this->contactOptInService->setOptInStatus(
            (int) $contactId,
            $validated['channel'],
            (bool) $validated['opted_in'],
            $validated['consent_text'] ?? null,
            $validated['source_ref'] ?? null,
            $validated['consent_meta_json'] ?? []
        );

        return response()->json([
            'success' => true,
            'data' => $optIn,
        ]);
    }
}
