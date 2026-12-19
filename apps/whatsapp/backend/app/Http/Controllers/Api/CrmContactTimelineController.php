<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\CrmTimelineEvent;
use Illuminate\Http\Request;

class CrmContactTimelineController extends Controller
{
    public function index(Request $request, string $contactId)
    {
        $this->authorize('viewAny', Contact::class);

        $contact = Contact::query()->findOrFail($contactId);
        $perPage = (int) $request->query('per_page', 100);

        $events = CrmTimelineEvent::query()
            ->with('creator:id,name')
            ->where('contact_id', $contact->id)
            ->orderByDesc('occurred_at')
            ->paginate($perPage);

        return $events->through(function (CrmTimelineEvent $event) {
            return [
                'id' => $event->id,
                'contact_id' => $event->contact_id,
                'type' => $event->type,
                'payload_json' => $event->payload_json,
                'occurred_at' => $event->occurred_at,
                'created_by' => $event->created_by,
                'creator' => $event->creator ? [
                    'id' => $event->creator->id,
                    'name' => $event->creator->name,
                ] : null,
                'created_at' => $event->created_at,
            ];
        });
    }
}

