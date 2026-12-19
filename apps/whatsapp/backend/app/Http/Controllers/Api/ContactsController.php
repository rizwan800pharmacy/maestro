<?php
// Thishan 2025/09/06
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Message;
use App\Models\Conversation;
use App\Models\DemoVehicle;
use App\Models\DemoShipment;
use Illuminate\Http\Request;
use App\Models\Media;
use App\Services\CRM\ContactService;

class ContactsController extends Controller
{
    public function __construct(
        private readonly ContactService $contactService
    ) {
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Contact::class);

        $keyword  = $request->query('search');
        $perPage = (int) $request->query('per_page', 100);

        $convs = $this->contactService->paginate($keyword, $perPage);

        return $convs->through(function (Contact $c) {
            return [
                'id'                => $c->id,
                'wa_id'             => $c->wa_id,
                'phone_e164'        => $c->phone_e164,
                'name'              => $c->name,
                'lastname'          => $c->lastname,
                'owner_user_id'     => $c->owner_user_id,
                'source_id'         => $c->source_id,
                'status'            => $c->status,
                'language'          => $c->language,
                'locale'            => $c->locale,
                'labels'            => $c->labels,
                'blocked'           => $c->blocked,
                'created_at'        => $c->created_at,
                'updated_at'        => $c->updated_at,
                'conversations'     => $c->conversations ? $c->conversations->toArray() : []
            ];
        });
    }

    public function show(string $id)
    {
        $contact = Contact::query()->findOrFail($id);
        $this->authorize('view', $contact);

        return response()->json($contact);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Contact::class);

        $validated = $request->validate([
            'wa_id' => 'nullable|string|max:32',
            'phone_e164' => 'nullable|string|max:32',
            'phone' => 'nullable|string|max:32',
            'name' => 'nullable|string|max:191',
            'lastname' => 'nullable|string|max:191',
            'owner_user_id' => 'nullable|integer|exists:users,id',
            'source_id' => 'nullable|string|max:191',
            'status' => 'nullable|string|max:64',
            'language' => 'nullable|string|max:16',
            'locale' => 'nullable|string|max:5',
            'labels' => 'nullable|array',
            'blocked' => 'nullable|boolean',
        ]);

        if (empty($validated['wa_id']) && empty($validated['phone_e164']) && empty($validated['phone'])) {
            return response()->json([
                'success' => false,
                'message' => 'wa_id or phone is required.',
            ], 422);
        }

        $contact = $this->contactService->create($validated);

        return response()->json([
            'success' => true,
            'data' => $contact,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $authTenantId = (int) (auth()->user()?->tenant_id ?? 0);
        $ctxTenantId = (int) (app(\App\Services\Tenancy\TenantContext::class)->tenantId() ?? 0);
        $effectiveTenantId = $authTenantId > 0 ? $authTenantId : $ctxTenantId;
        $isSuperAdmin = !empty(auth()->user()?->is_super_admin);

        $contact = Contact::query()
            ->withoutGlobalScope('tenant')
            ->when(!$isSuperAdmin && $effectiveTenantId > 0, fn ($q) => $q->where('tenant_id', $effectiveTenantId))
            ->where(function ($q) use ($id) {
                $q->where('id', $id)
                    ->orWhere('source_id', (string) $id);
            })
            ->first();

        if (!$contact) {
            return response()->json([
                'success' => false,
                'message' => 'Contact id not found for this tenant.',
            ], 404);
        }
        $this->authorize('update', $contact);

        $data = $request->validate([
            'name' => 'sometimes|nullable|string|max:191',
            'lastname' => 'sometimes|nullable|string|max:191',
            'owner_user_id' => 'sometimes|nullable|integer|exists:users,id',
            'source_id' => 'sometimes|nullable|string|max:191',
            'status' => 'sometimes|nullable|string|max:64',
            'language' => 'sometimes|nullable|string|max:16',
            'locale' => 'sometimes|nullable|string|max:5',
            'labels' => 'sometimes|nullable|array',
            'blocked' => 'sometimes|boolean',
        ]);

        try {
            $contact = $this->contactService->update($contact, $data);
            return response()->json([
            	'success' => true,
            	'data' => $contact
            ]);
        } catch (\Throwable $th) {
        
        	return response()->json([
            	'success' => false,
            	'message' => $th->getMessage()
            ], 500);
        }
    }

    public function destroy(string $id)
    {
        $contact = Contact::query()->findOrFail($id);
        $this->authorize('delete', $contact);
        $contact->delete();

        return response()->json([
            'success' => true,
        ]);
    }

    public function messages($customerId)
    {
        $this->authorize('viewAny', Contact::class);

        $q = Message::query()
                ->leftJoin('conversations', 'messages.conversation_id', '=', 'conversations.id')
                ->where('conversations.contact_id', $customerId)
                ->get();
        return response()->json([
        	'success' => true,
        	'data' => $q
        ]);
    }

    public function media($contactId) {
        $this->authorize('viewAny', Contact::class);

        $result = Media::query()
            ->leftJoin('messages', 'media.message_id', '=', 'messages.id')
            ->leftJoin('conversations', 'messages.conversation_id', '=', 'conversations.id')
            ->where('conversations.contact_id', $contactId)
            ->get(['media.*']);

        return response()->json([
            'success' => true,
            'data' => $result
        ]);
    }

    public function vehicles($contactId)
    {
        $this->authorize('viewAny', Contact::class);

        $contact = Contact::query()->findOrFail($contactId);
        $tenantId = (int) ($contact->tenant_id ?? auth()->user()?->tenant_id ?? app(\App\Services\Tenancy\TenantContext::class)->tenantId() ?? 0);
        $phoneDigits = preg_replace('/\D+/', '', (string) ($contact->phone_e164 ?: $contact->wa_id));

        $rows = DemoVehicle::query()
            ->when($tenantId > 0, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('phone_e164', $phoneDigits)
            ->orderByDesc('last_signal_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function shipments($contactId)
    {
        $this->authorize('viewAny', Contact::class);

        $contact = Contact::query()->findOrFail($contactId);
        $tenantId = (int) ($contact->tenant_id ?? auth()->user()?->tenant_id ?? app(\App\Services\Tenancy\TenantContext::class)->tenantId() ?? 0);
        $phoneDigits = preg_replace('/\D+/', '', (string) ($contact->phone_e164 ?: $contact->wa_id));

        $rows = DemoShipment::query()
            ->when($tenantId > 0, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('phone_e164', $phoneDigits)
            ->orderByDesc('last_update_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function internalNotes(Request $request, $contactId) {
        $this->authorize('viewAny', Contact::class);

        $perPage = (int) $request->query('per_page', 100);
        $q = Message::query()
                ->leftJoin('conversations', 'messages.conversation_id', '=', 'conversations.id')
                ->where('conversations.contact_id', $contactId)
                ->where('type', 'note')
                ->orderByDesc('messages.created_at')
                ->paginate($perPage);

        return response()->json([
        	'success' => true,
        	'data' => $q
        ]);
    }




    public function newContacts(Request $request)
    {
        $this->authorize('viewAny', Contact::class);

        $timezone = config('app.timezone');

        $startDate = $request->query('start_date')
            ? \Carbon\Carbon::parse($request->query('start_date'), $timezone)->startOfDay()
            : now($timezone)->startOfDay();

        $endDate = $request->query('end_date')
            ? \Carbon\Carbon::parse($request->query('end_date'), $timezone)->endOfDay()
            : now($timezone)->endOfDay();

        $contacts = Contact::whereBetween('created_at', [$startDate, $endDate])
            ->orderByDesc('created_at')
            ->get();

        // Group contacts by creation date
        $groupedContacts = $contacts->groupBy(function($contact) {
            return $contact->created_at->format('Y-m-d');
        });

        // Format the grouped data
        $data = $groupedContacts->map(function($contactsOnDate, $date) use ($timezone) {
            return [
                'date' => $date,
                'contacts' => $contactsOnDate->map(function($contact) use ($timezone) {
                    $contactArray = $contact->toArray();
                    // Add Dubai timezone timestamp for clarity
                    $contactArray['created_at_local'] = $contact->created_at->timezone($timezone)->toDateTimeString();
                    return $contactArray;
                })->values(),
                'count' => $contactsOnDate->count()
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'grouped_contacts' => $data,
                'total_count' => $contacts->count(),
                'date_range' => [
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),
                    'timezone' => $timezone
                ]
            ]
        ]);
    }

}
