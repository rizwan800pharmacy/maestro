<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Message;
use App\Models\ConversationPin;
use App\Services\CRM\TagService;
use App\Services\Tenancy\TenantContext;
use Carbon\Carbon;

class ConversationController extends Controller
{
    public function __construct(
        private readonly TagService $tagService,
        private readonly TenantContext $tenantContext
    ) {
    }

    public function index(Request $request)
    {
        $status  = $request->query('status', 'all'); // open|resolved|all
        $perPage = (int) $request->query('per_page', 100);
        $authTenantId = (int) (auth()->user()?->tenant_id ?? 0);
        $isSuperAdmin = !empty(auth()->user()?->is_super_admin);
        $tenantId = $authTenantId > 0
            ? $authTenantId
            : ($isSuperAdmin ? 0 : (int) ($this->tenantContext->tenantId() ?? 0));

       $q = Conversation::query()
    ->with([
        'contact' => function ($query) use ($tenantId) {
            $query
                ->withoutGlobalScope('tenant')
                ->when($tenantId > 0, fn ($q) => $q->where('contacts.tenant_id', $tenantId))
                ->select('id', 'tenant_id', 'name', 'lastname', 'phone_e164', 'wa_id', 'source_id');
        },
        'contact.academyStudents' => function ($query) {
            $query
                ->select('id', 'tenant_id', 'contact_id', 'display_name', 'age', 'avatar_path', 'status')
                ->where('status', 'active')
                ->orderBy('display_name');
        },
        'department:id,name',
        'assigned:id,name',
        'lastMessage' => function ($query) use ($tenantId) {
            $query
                ->withoutGlobalScope('tenant')
                ->when($tenantId > 0, fn ($q) => $q->where('messages.tenant_id', $tenantId));
        },
                'conversationPins' => function ($q) {
                    $q->where(function($qs) {
                        $qs->where('expires_at', '>', now())->orWhereNull('expires_at');
                    });
                },'conversationPins.user:id,name'
    ])
    ->withCount([
        'messages as unread' => fn($q) => $q->where('direction','in')->whereNull('read_at')
    ])
    ->when($tenantId > 0, fn($query) => $query->where('conversations.tenant_id', $tenantId))
    ->orderByDesc('last_message_at');

if ($status !== 'all') {
    $q->where('status', $status);
}

$convs = $q->paginate($perPage);

return $convs->through(function (Conversation $c) {
    $fullName = trim(implode(' ', array_filter([
        (string) ($c->contact?->name ?? ''),
        (string) ($c->contact?->lastname ?? ''),
    ])));
    $customerName = $fullName !== ''
        ? $fullName
        : ((string) ($c->contact?->phone_e164 ?? $c->contact?->wa_id ?? ('Customer #' . $c->id)));

    $conversationPin = null;
    if ($c->conversationPins && $c->conversationPins->isNotEmpty()) {
        $conversationPin = $c->conversationPins->first();
    }

	$lastMessage = $c?->lastMessage;
	// if($lastMessage) {
	// // $lastMessage->fill(['created_at' => optional($lastMessage->created_at)->toIso8601String()]);
	// $lastMessage->created_at = optional($lastMessage->created_at)->toIso8601String();
	// $lastMessage->updated_at = optional($lastMessage->updated_at)->toIso8601String();
	// }

    return [
        'id'               => $c->id,
    	'department_id'	   => $c->department_id,
    	'department_name'	   => $c->department?->name ?? "N/A",
    	'assigned_to'	   => $c->assigned_to,
        'assigned_to_name' => $c->assigned?->name ?? "N/A",
        'contact_id'       => $c->contact_id,
        'phone'            => $c->contact?->phone_e164 ?? $c->contact?->wa_id,
        'customer_name'    => $customerName,
        'status'           => $c->status,
        'last_message_at'  => optional($c->last_message_at)->toIso8601String(),
        'last_cust_message_at'  => optional($c->last_customer_message_at)->toIso8601String(),
    	'session_expires_at' => optional($c->session_expires_at)->toIso8601String(),
    	'tags'				=> $c->tags,
        'unread'           => (int) $c->unread,               // <-- only unread inbound
        'contact'          => [
            'id'         => $c->contact_id,
            'source_id'  => $c->contact?->source_id,
            'name'       => $c->contact?->name,
            'lastname'       => $c->contact?->lastname,
            'phone_e164' => $c->contact?->phone_e164,
            'wa_id'      => $c->contact?->wa_id,
            'students'   => $c->contact?->academyStudents?->map(fn ($student) => [
                'id' => $student->id,
                'display_name' => $student->display_name,
                'age' => $student->age,
                'avatar_path' => $student->avatar_path,
                'status' => $student->status,
            ])->values() ?? [],
        ],
   		'resolution_code' 				=> $c->resolution_code,
   		'resolution_summary' 				=> $c->resolution_summary,
   		'resolved_at' 				=> $c->resolved_at,
    	'last_message' => $lastMessage,// ?? $c?->lastMessage,
        'pin' => $conversationPin,
        'is_pinned' => ($conversationPin?->id > 0),
    	'is_unread' => $c->is_unread,
    'onhold_reason' => $c->onhold_reason,
    'onhold_details' => $c->onhold_details,
    'onhold_at' => $c->onhold_at
        // (optional) add a preview if you like
        // 'last_body' => optional($c->messages()->latest('created_at')->first())->body,
    ];
});

    }

	public function resolve(Request $request, string $id)
    {
    	//'resolution_code', 'resolution_summary', 'resolved_at'
    	$validated = $request->validate([
        	'resolution_code' => 'required|string',
        	'resolution_summary' => 'nullable|string'
        ]);
    
    	$conversation = Conversation::query()->find($id);
    
    	if($conversation) {

        	//21. conv should not be resolved by anyone only resolved by the assigned agent
            if($conversation->assigned_to != auth()->user()->id){
                return response()->json([
                    'success' => false,
                    'message' => "You're not authorized to resolve this conversation"
                ], 400);
            }
        
        	$conversation->update([
        		'resolution_code' => $validated['resolution_code'],
        		'resolution_summary' => $validated['resolution_summary'] ?? null,
        		'resolved_at' => now(),
        		'status' => 'resolve'
        	]);

        $agentName = implode(' ', [auth()->user()->name, auth()->user()->lastname]);
        // Create OUTBOUND message row (no wamid yet)
        $m = new Message([
            'id'              => (string) Str::ulid(),
            'conversation_id' => $conversation->id,
            'direction'       => 'out',
            'type'            => 'resolve',
            'body'            => $agentName,
            'send_status'     => 'read',          // queued -> sent -> delivered -> read
            'metadata'        => array_filter([
                'resolved_by_id' => auth()->user()->id,
                'resolved_by_name' => $agentName,
                'resolution_code' => $validated['resolution_code'],
                'resolution_summary' => $validated['resolution_summary']
            ]),
        ]);
        $m->save();
        
        	return response()->json([
            	'success' => true,
            	'data' => $conversation->toArray()
            ]);
        }
    
    	return response()->json([
        	'success' => false,
        ]);
    }

    public function tags(Request $request, string $id)
    {
        $validated = $request->validate([
            'tags' => 'nullable|array'
        ]);

        $conversation = Conversation::query()->find($id);

        if(!$conversation) {
            return response()->json([
                'success' => false,
            ]);
        }

        $tags = $this->tagService->syncConversationTags($conversation, $validated['tags'] ?? []);

        return response()->json([
            'success' => true,
            'data' => array_merge($conversation->fresh()->toArray(), [
                'tags' => $tags,
            ]),
        ]);
    }

    public function pin(Request $request, $conversationId)
    {
        $validated = $request->validate([
            'duration' => 'required|numeric|min:1'
        ]);
    
        try {
            $user = $request->user();
            $tenantId = (int) ($user?->tenant_id ?? 0);

            $isAssigned = Conversation::query()
                ->withoutGlobalScope('tenant')
                ->where('id', $conversationId)
                ->where('assigned_to', $user->id)
                ->when($tenantId > 0, function ($q) use ($tenantId) {
                    $q->where(function ($inner) use ($tenantId) {
                        $inner->where('tenant_id', $tenantId)->orWhereNull('tenant_id');
                    });
                })
                ->exists();

        	if(!$isAssigned) {
                return response()->json([
                    'success' => false,
                    'message' => "You're not assigned to this conversation."
                ]);            
            }

        	// Remove expired pins
        	ConversationPin::query()->where('expires_at', '<', now())->delete();
        
        
        	// Remove detached pins (same legacy-safe tenant handling as assignment check)
        	$currentPins = Conversation::query()
                ->withoutGlobalScope('tenant')
                ->where('assigned_to', $user->id)
                ->when($tenantId > 0, function ($q) use ($tenantId) {
                    $q->where(function ($inner) use ($tenantId) {
                        $inner->where('tenant_id', $tenantId)->orWhereNull('tenant_id');
                    });
                })
                ->pluck('id');
        	ConversationPin::query()->where('user_id', $user->id)->whereNotIn('conversation_id', $currentPins)->delete();
        
            // Hanlde maximum number of pins allowed per user
            $currentCount = ConversationPin::query()->where('user_id', $user->id)->count();
            $maxPinsAllowed = (int)config('wa.conversation_max_pins', 3);
            if($maxPinsAllowed <= $currentCount) {
                return response()->json([
                    'success' => false,
                    'message' => "Maximum number of allowed pins {$maxPinsAllowed} already allocated."
                ]);
            }

            $expireAt = Carbon::now()->addMinutes($validated['duration']);
            //$expireAt = Carbon::now()->addMinutes(3);

            /// insert new pin
            $pin = ConversationPin::firstOrCreate([
                'conversation_id' => $conversationId,
                'user_id' => $user->id,
                'expires_at' => $expireAt
            ]);

            return response()->json([
                'success' => true,
                'data' => $pin
            ]);
        } catch(\Throwable $throwable) {
            return response()->json([
                'success' => false,
                'message' => $throwable->getMessage()
            ], 500);
        }
    }

    public function unpin($conversationId)
    {
        try {
            $status = ConversationPin::query()->where('conversation_id', $conversationId)->where('user_id', auth()->user()->id)->delete();
            return response()->json([
                'success' => $status,
                'data' => [
                    'conversation_id' => $conversationId,
                ]
            ]);
        } catch(\Throwable $throwable) {
            return response()->json([
                'success' => false,
                'message' => $throwable->getMessage()
            ], 500);
        }
    }

    public function markUnread(Request $request, $conversationId)
    {
        $validated = $request->validate([
            'read' => 'required|boolean'
        ]);
        try {
            $conversation = Conversation::query()->findOrFail($conversationId);
                $conversation->update([
                    'is_unread' => !$validated['read']
                ]);
                return response()->json([
                    'success' => true,
                    'data' => $conversation
                ]);
        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage()
            ], 500);
        }
    }

	public function onhold(Request $request, string $id)
    {
    	$validated = $request->validate([
        	'reason' => 'required|string',
            'details' => 'nullable|string',
        ]);

    	$conversation = Conversation::query()->find($id);

    	if($conversation) {

        	//21. conv should not be resolved by anyone only resolved by the assigned agent
            if($conversation->assigned_to != auth()->user()->id){
                return response()->json([
                    'success' => false,
                    'message' => "You're not authorized to hold/unhold this conversation"
                ], 400);
            }


            $data = [
                'onhold_reason' => $validated['reason'],
                'onhold_details' => $validated['details'] ?? null,
                'onhold_at' => now(),
            ];

            if($conversation->status == 'onhold') {
                $data['resolved_at'] = null;
                $data['status'] = 'open';
            	$conversation->update($data);
            } else {
                $data['status'] = 'onhold';
            	$conversation->update($data);
            }

            $agentName = implode(' ', [auth()->user()->name, auth()->user()->lastname]);

            // Create OUTBOUND message row (no wamid yet)
            $m = new Message([
                'id'              => (string) Str::ulid(),
                'conversation_id' => $conversation->id,
                'direction'       => 'out',
                'type'            => 'onhold',
                'body'            => $agentName,
                'send_status'     => 'read',          // queued -> sent -> delivered -> read
                'metadata'        => array_filter([
                    'agent_id' => auth()->user()->id,
                    'agent_name' => $agentName,
                    'reason' => $validated['reason'],
                    'details' => $validated['details'] ?? null,
                    'action' => ($conversation->status == 'onhold') ? 'put_on_hold' : 'removed_from_hold',
                ]),
            ]);
            $m->save();

        	return response()->json([
            	'success' => true,
            	'data' => $conversation->toArray()
            ]);
        }

    	return response()->json([
        	'success' => false,
        ]);
    }

    public function internalNotes(Request $request, $conversationId) {
        $perPage = (int) $request->query('per_page', 100);
        $q = Message::query()
                ->where('type', 'note')
        		->where('conversation_id', $conversationId)
                ->orderByDesc('messages.created_at')
                ->paginate($perPage);

        return response()->json([
        	'success' => true,
        	'data' => $q
        ]);
    }
}
