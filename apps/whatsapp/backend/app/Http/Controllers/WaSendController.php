<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\{Contact, Conversation, Message, WaTemplate, DemoVehicle, DemoShipment, SaasTenant};
use App\Jobs\SendWaTextJob;
use App\Services\WhatsAppService;
use App\Jobs\SendWaMediaJob; 
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Arr;
use App\Services\AssignmentService;
use App\Services\CRM\LeadLinkService;
use App\Services\Tenancy\TenantContext;
use App\Models\Department;
use App\Models\User;




class WaSendController extends Controller
{
    public function __construct(
        private AssignmentService $assign,
        private LeadLinkService $leadLinkService
    )
    {

    }

    /**
     * Send a text message (unchanged from yours)
     */
    public function text(Request $r)
    {
        $data = $r->validate([
            'conversation_id' => 'nullable|integer|exists:conversations,id',
            'to'              => 'nullable|string',      // E.164; required if no conversation_id
            'text'            => 'required|string|max:4000',
        	'name'            => 'nullable|string',
            'lastname'            => 'nullable|string',
        	'reply_to_wamid'  => 'nullable|string',  
        ]);
        abort_unless($data['conversation_id'] ?? $data['to'] ?? null, 422, 'to or conversation_id required');

        $msg = DB::transaction(function () use ($data) {
            $authUser = auth()->user();
            $tenantId = (int) ($authUser?->tenant_id ?: app(TenantContext::class)->tenantId() ?: 0);

            // Resolve conversation
            if (!empty($data['conversation_id'])) {
                $conv = Conversation::withoutGlobalScope('tenant')
                    ->lockForUpdate()
                    ->where('id', $data['conversation_id'])
                    ->first();

                if (!$conv) {
                    abort(404, 'Conversation not found');
                }

                // Prevent cross-tenant sends; if legacy row has null tenant, bind it now.
                if ($tenantId > 0 && !empty($conv->tenant_id) && (int) $conv->tenant_id !== $tenantId) {
                    abort(403, 'Conversation does not belong to your tenant');
                }
                if ($tenantId > 0 && empty($conv->tenant_id)) {
                    $conv->tenant_id = $tenantId;
                    $conv->save();
                }
                if ($tenantId === 0 && !empty($conv->tenant_id)) {
                    $tenantId = (int) $conv->tenant_id;
                }
            } else {
                $contactQuery = Contact::withoutGlobalScope('tenant')
                    ->where('wa_id', $data['to']);

                if ($tenantId) {
                    $contactQuery->where('tenant_id', $tenantId);
                }

            	$contact = $contactQuery->first();

            	if(!$contact) {
                	$contact = Contact::create([
                        'tenant_id' => $tenantId,
                    	'wa_id' => $data['to'],
                        'phone_e164' => $data['to'],
                         'name' => $data['name'] ?? null,
                         'lastname' => $data['lastname'] ?? null,
                         'locale' => 'en'
                    ]);
                }
            /*
                $contact = Contact::firstOrCreate(
                    ['wa_id' => $data['to']],
                    [
                        'phone_e164' => $data['to'],
                         'name' => $data['name'] ?? null,
                         'lastname' => $data['lastname'] ?? null,
                         'locale' => 'en'
                    ]
                );*/
            
                $conversationLookup = ['contact_id' => $contact->id];
                if ($tenantId) {
                    $conversationLookup['tenant_id'] = $tenantId;
                }

                $conv = Conversation::firstOrCreate(
                    $conversationLookup,
                    [
                        'tenant_id' => $tenantId,
                        'department_id' => $authUser?->department_id,
                        'assigned_to' => $authUser?->id,
                        'status' => 'open',
                    ]
                );
            
            	/*
            	if("open" != $conv->status && "awaiting" != $conv->status) {
                	$conv = Conversation::create([
                        'contact_id' => $contact->id
                        'department_id' => auth()->user()->department_id,
                        'assigned_to' => auth()->user()->id
                    ]);
                }*/
            }
        
        	if('awaiting' == $conv->status){
            	$conv->status = 'open';
            }

            if ($authUser) $conv->logisti_ai_handoff_at = now();
        	$conv->last_agent_reply_at = now();
			$conv->last_message_at = \Carbon\Carbon::now('Asia/Dubai'); // Will be updated with WhatsApp timestamp by job
        	$conv->save();

            // Keep CRM linkage intact in outbound flow.
            if (!empty($conv->contact_id)) {
                $this->leadLinkService->findOrCreateOpenLeadForConversation($conv, $authUser);
            }
        
        
            // If the conv is currently resolved, assign currnt user/agent and move to agent's department
            $this->assign->resumeFromResolved($conv, auth()->user()->department_id, auth()->user()->id, "Agent sent text");
        	// if("resolve"===$conv->status) {
        	// $conv->status = "open";
        	// $conv->department_id = auth()->user()->department_id;
        	// $conv->assigned_to = auth()->user()->id;
        	// }
        	// $conv->save();
        	
            // Create OUTBOUND message row (no wamid yet)
            $m = new Message([
                'id'              => (string) Str::ulid(),
                'tenant_id'       => $conv->tenant_id ?: $tenantId,
                'conversation_id' => $conv->id,
                'direction'       => 'out',
                'type'            => 'text',
                'body'            => $data['text'],
                'send_status'     => 'queued',          // queued -> sent -> delivered -> read
            	'metadata'		  => [
                	'reply_to_wamid' => $data['reply_to_wamid'] ?? null,   // <— NEW (used by job)
            	],
            	//'metadata'        => array_filter([
                	//'reply_to_wamid' => $data['reply_to_wamid'] ?? null,   // <— NEW (used by job)
            	//]),
            ]);
            $m->save();

            return $m;
        });

        // Dispatch async sender (or use sync while testing)
        if (config('services.rental_demo')) {
            $msg->update(['send_status'=>'sent','sent_at'=>now(),'metadata'=>array_merge($msg->metadata ?? [], ['demo'=>true,'transport'=>'local-demo'])]);
        } else {
            SendWaTextJob::dispatch($msg->id);
        }

        return response()->json(['ok' => true, 'message_id' => $msg->id]);
    }

    /**
     * Send a reaction to an existing WhatsApp message.
     * Body:
     *  - conversation_id OR to (E.164)
     *  - target_wamid (the message you are reacting to)
     *  - emoji (default 👍; set "" to remove your reaction)
     */

/*
    public function react(Request $r, WhatsAppService $wa)
    {
        $data = $r->validate([
            'conversation_id' => 'nullable|integer|exists:conversations,id',
            'to'              => 'nullable|string',
            'target_wamid'    => 'required|string',
            'emoji'           => 'nullable|string',
        ]);
        abort_unless($data['conversation_id'] ?? $data['to'] ?? null, 422, 'to or conversation_id required');

        // Resolve recipient
        if (!empty($data['to'])) {
            $to = $data['to'];
        } else {
            $conv = Conversation::with('contact')->findOrFail($data['conversation_id']);
            $to = $conv->contact?->phone_e164 ?? $conv->contact?->wa_id;
        }

        $emoji = array_key_exists('emoji', $data) ? (string) $data['emoji'] : '👍';

        // Call WA API
        $api = $wa->sendReaction($to, $data['target_wamid'], $emoji);

        // Update local metadata on the target message so your UI reflects it immediately
        if ($target = Message::where('wamid', $data['target_wamid'])->first()) {
            $meta = $target->metadata ?? [];
            $meta['reactions'] = $meta['reactions'] ?? [];

            // tag under 'business' (you can also key by your WABA number if you prefer)
            if ($emoji === '' || $emoji === null) {
                unset($meta['reactions']['business']);
            } else {
                $meta['reactions']['business'] = [
                    'emoji' => $emoji,
                    'ts'    => now()->toIso8601String(),
                ];
            }

            $target->metadata = $meta;
            $target->save();
        }

        return response()->json(['ok' => true, 'api' => $api]);
    }

*/


public function react(Request $r, WhatsAppService $wa)
{
    $data = $r->validate([
        'conversation_id' => 'nullable|integer|exists:conversations,id',
        'to'              => 'nullable|string',
        // accept either key name
        'message_wamid'   => 'nullable|string',
        'target_wamid'    => 'nullable|string',
        'emoji'           => 'nullable|string|max:16',
    ]);
    abort_unless($data['conversation_id'] ?? $data['to'] ?? null, 422, 'to or conversation_id required');

    $target = $data['message_wamid'] ?? $data['target_wamid'] ?? null;
    if (!$target) {
        return response()->json(['message' => 'message_wamid (or target_wamid) required'], 422);
    }

    // Resolve recipient
    if (!empty($data['to'])) {
        $to = $data['to'];
    } else {
        $conv = Conversation::with('contact')->findOrFail($data['conversation_id']);
        $to = $conv->contact?->phone_e164 ?? $conv->contact?->wa_id;
    }

    if($conv) {
        // If the conv is currently resolved, assign currnt user/agent and move to agent's department
        $this->assign->resumeFromResolved($conv, auth()->user()->department_id, auth()->user()->id, "Agent reaction");
    	$conv->last_agent_reply_at = now();
    	$conv->save();
    }

    $emoji = array_key_exists('emoji', $data) ? (string) $data['emoji'] : '👍';

    // Call WA API
    $api = $wa->sendReaction($to, $target, $emoji);
        	$conv->last_agent_reply_at = now();
        	$conv->save();

    // Update local metadata on the target message (so UI updates immediately)
    if ($targetMsg = Message::where('wamid', $target)->first()) {
        $meta = $targetMsg->metadata ?? [];
        $meta['reactions'] = $meta['reactions'] ?? [];
        if ($emoji === '' || $emoji === null) {
            unset($meta['reactions']['business']);
        } else {
            $meta['reactions']['business'] = [
                'emoji' => $emoji,
                'ts'    => now()->toIso8601String(),
            ];
        }
        $targetMsg->metadata = $meta;
        $targetMsg->save();
    }

    return response()->json(['ok' => true, 'api' => $api]);
}



    //upload media
   public function media(Request $r)
{
    $isMultipart = $r->hasFile('file');

    $rules = [
        'conversation_id' => 'nullable|integer|exists:conversations,id',
        'to'              => 'nullable|string', // required if no conversation_id
        'type'            => 'required|string|in:image,document,audio,video,sticker,pdf',
        'caption'         => 'nullable|string|max:1000',
        'filename'        => 'nullable|string|max:190',
        'name'            => 'nullable|string',
            'lastname'            => 'nullable|string',
    ];
    if ($isMultipart) {
        $rules['file'] = 'required|file|max:51200'; // 50MB
    } else {
        $rules['url']  = 'required|url';
    }

    $data = $r->validate($rules);
    abort_unless(($data['conversation_id'] ?? null) || ($data['to'] ?? null), 422, 'to or conversation_id required');

    // Resolve conversation & recipient
    [$conv, $to] = DB::transaction(function () use ($data) {
        $authUser = auth()->user();
        $tenantId = (int) ($authUser?->tenant_id ?: app(TenantContext::class)->tenantId() ?: 0);

        if (!empty($data['conversation_id'])) {
            $conv = Conversation::withoutGlobalScope('tenant')
                ->lockForUpdate()
                ->where('id', $data['conversation_id'])
                ->firstOrFail();

            if ($tenantId > 0 && !empty($conv->tenant_id) && (int) $conv->tenant_id !== $tenantId) {
                abort(403, 'Conversation does not belong to your tenant');
            }
            if ($tenantId > 0 && empty($conv->tenant_id)) {
                $conv->tenant_id = $tenantId;
                $conv->save();
            }

            $contact = Contact::withoutGlobalScope('tenant')
                ->where('id', (int) $conv->contact_id)
                ->when($tenantId > 0, fn ($q) => $q->where('tenant_id', $tenantId))
                ->firstOrFail();
            $to   = $contact->phone_e164 ?? $contact->wa_id;
        } else {
            $contactLookup = ['wa_id' => $data['to']];
            if ($tenantId > 0) {
                $contactLookup['tenant_id'] = $tenantId;
            }

            $contact = Contact::firstOrCreate($contactLookup, [
                'tenant_id' => $tenantId > 0 ? $tenantId : null,
                'phone_e164' => $data['to'],
                'name' => $data['name'] ?? null,
                'lastname' => $data['lastname'] ?? null,
                'locale' => 'en',
                'source_id' => 'whatsapp:' . $data['to'],
                'status' => 'active',
            ]);
            $conv = Conversation::firstOrCreate(
            	['contact_id' => $contact->id, 'tenant_id' => ($tenantId > 0 ? $tenantId : null), 'status' => 'open'],
            	//Thishan
            	[
               	'department_id' => auth()->user()->department_id,
               	'assigned_to' => auth()->user()->id
            	]
            );
            $to   = $contact->phone_e164 ?? $contact->wa_id;
        }
        if($conv) {
            // If the conv is currently resolved, assign currnt user/agent and move to agent's department
            $this->assign->resumeFromResolved($conv, auth()->user()->department_id, auth()->user()->id, "Agent sent media");
        
        	if('awaiting' == $conv->status){
            	$conv->status = 'open';
            	$conv->save();
            }
        }
        return [$conv, $to];
    });

    // Persist upload to PUBLIC disk so UI can serve it at /storage/outgoing/...
    $absPath   = null;     // absolute path on server for fopen()
    $publicRel = null;     // relative public path like "outgoing/2025/09/02/ULID-name.ext"
    $fileMime  = null;
    $fileName  = $data['filename'] ?? null;

    if ($isMultipart) {
        $uploaded = $r->file('file'); // Illuminate\Http\UploadedFile
        $fileMime = $uploaded->getClientMimeType() ?: $uploaded->getMimeType() ?: 'application/octet-stream';

        $origName = $uploaded->getClientOriginalName() ?: 'upload.bin';
        $safeName = preg_replace('/[^\w.\-]+/', '_', $origName) ?: 'upload.bin';
        $fileName = $fileName ?: $origName;

        // e.g. storage/app/public/outgoing/2025/09/02
        $dirRel = 'outgoing/'.date('Y/m/d');
        Storage::disk('public')->makeDirectory($dirRel); // ensure nested dirs exist on public disk

        $fname     = Str::ulid().'-'.$safeName;
        $storedRel = Storage::disk('public')->putFileAs($dirRel, $uploaded, $fname); // returns relative path or false

        if (!$storedRel) {
            // Fallback: move() directly into physical public disk root
            $absDir = rtrim(config('filesystems.disks.public.root'), '/').'/'.$dirRel;
            if (!is_dir($absDir)) @mkdir($absDir, 0775, true);
            $uploaded->move($absDir, $fname);
            $storedRel = $dirRel.'/'.$fname;
        }

        $publicRel = $storedRel; // relative under storage/app/public
        // Absolute path for fopen(); Storage::disk('public')->path() available on recent Laravel
        $absPath = method_exists(Storage::disk('public'), 'path')
            ? Storage::disk('public')->path($publicRel)
            : storage_path('app/public/'.$publicRel);

        if (!is_file($absPath)) {
            Log::error('Media persist failed (outgoing)', [
                'public_rel' => $publicRel,
                'abs'        => $absPath,
                'disk_root'  => config('filesystems.disks.public.root') ?? null,
            ]);
            abort(500, 'Could not persist uploaded file');
        }
    }

    // Create OUTBOUND message row (prime metadata.media so UI can render immediately)
    $meta = [
        'outbound' => [
            'by'       => 'api',
            'mode'     => $isMultipart ? 'file' : 'url',
            'filename' => $fileName,
            'url'      => $data['url'] ?? null,
        ],
    ];
    if ($publicRel || $fileMime) {
        $meta['media'] = [
            'path'     => $publicRel, // UI can turn into /storage/<path>
            'mime'     => $fileMime,
            'filename' => $fileName,
            // 'id' will be filled after upload in the job
        ];
    }

    $m = new Message([
        'id'              => (string) Str::ulid(),
        'conversation_id' => $conv->id,
        'direction'       => 'out',
        'type'            => $data['type'],
        'body'            => $data['caption'] ?? null,
        'send_status'     => 'queued',
        'metadata'        => $meta,
    ]);
    $m->save();

    // Queue the sender (HIGH priority)
    SendWaMediaJob::dispatch(
        messageId: $m->id,
        to:        $to,
        type:      $data['type'],
        caption:   $data['caption'] ?? null,
        filename:  $fileName,
        filePath:  $absPath,             // persistent file path (or null if link mode)
        fileMime:  $fileMime,            // mime (or null)
        link:      $data['url'] ?? null
    )->onQueue('high');

   	$conv->last_agent_reply_at = now();
	$conv->last_message_at = \Carbon\Carbon::now('Asia/Dubai'); // Will be updated with WhatsApp timestamp by job
   	$conv->save();
   
    return response()->json(['ok' => true, 'message_id' => $m->id]);
}





public function template_working(\Illuminate\Http\Request $r)
{
    $data = $r->validate([
        'conversation_id' => 'nullable|integer|exists:conversations,id',
        'to'              => 'nullable|string',                     // E.164 (digits), required if no conversation_id
        'template_id'     => 'nullable|integer|exists:wa_templates,id',
        'name'            => 'nullable|required_without:template_id|string',
        'lastname'        => 'nullable|required_without:template_id|string',
        'language'        => 'nullable|string|max:10',              // e.g. en_US (default handled below)
        'components'      => 'array',                               // optional full WA components
        'params'          => 'array',                               // simple body params -> we map to components
        'params.*'        => 'string',
    	'body'			  => 'nullable|string'
    ]);

    if (empty($data['conversation_id']) && empty($data['to'])) {
        return response()->json(['message' => 'to or conversation_id required'], 422);
    }

    // --- Resolve recipient & ensure there is an open conversation ----
    if (!empty($data['conversation_id'])) {
        /** @var \App\Models\Conversation $conv */
        $conv = \App\Models\Conversation::lockForUpdate()->findOrFail($data['conversation_id']);
        $contact = \App\Models\Contact::findOrFail($conv->contact_id);
        $to = preg_replace('/\D+/', '', ($contact->phone_e164 ?: $contact->wa_id));
    } else {
        $to = preg_replace('/\D+/', '', (string) $data['to']);
    	$name = $data['name'] ?? null;
        $lastname = $data['lastname'] ?? null;
        $contact = \App\Models\Contact::firstOrCreate(
            ['wa_id' => $to],
            ['phone_e164' => $to, 'name' => $name, 'lastname'=>$lastname, 'locale' => 'en']
        );
        $conv = \App\Models\Conversation::firstOrCreate(
            ['contact_id' => $contact->id],
        	//Thishan
            [
               'department_id' => auth()->user()->department_id,
               'assigned_to' => auth()->user()->id,
            	'status' => 'open'
            ]
        );
    }

	
	// Insert initiate message when Agent sends initial template to the customer in the timeline (Thishan)
	if($conv->wasRecentlyCreated) {
    	$initiate = Message::updateOrCreate([
                        // set a ULID only on create — updateOrCreate will ignore this if row exists
                        'id'              => (string) Str::ulid(),
                        'conversation_id' => $conv->id,
                        'direction'       => 'in',
                        'type'            => 'initiate',
                        'body'            => "Customer",
                        'metadata'        => [],
                        'send_status'     => 'delivered',
                        'delivered_at'    => null,                	
       ]);
    }
    

    // --- Pull template metadata ---
    $tpl = null;
    if (!empty($data['template_id'])) {
        $tpl = \App\Models\WaTemplate::findOrFail($data['template_id']);
    }
    $name = $tpl->name ?? $data['name'];
    $lang = $tpl->language ?? ($data['language'] ?? 'en_US');
    // normalize short codes like "en" -> "en_US"
    if (\strlen($lang) === 2) {
        //$lang = $lang === 'en' ? 'en_US' : \strtolower($lang) . '_' . \strtoupper($lang);
    	$lang = $tpl->language ?? ($data['language'] ?? 'en'); 
    }

    // --- Build components from params, or honor full components if provided ---
    $params = array_values($data['params'] ?? []);
    $components = $data['components'] ?? null;

    // If the DB template has a placeholders count, enforce it
    $expected = null;
    if ($tpl && isset($tpl->placeholders) && $tpl->placeholders !== null) {
        $expected = (int) $tpl->placeholders;
    }

    if ($components === null) {
        if ($expected !== null) {
            // Enforce exact body param count when we know the template's expected count
            if (count($params) !== $expected) {
                return response()->json([
                    'message' => "Template expects {$expected} body parameter(s), got " . count($params)
                ], 422);
            }
        }

        if (count($params) > 0) {
            $components = [[
                'type' => 'body',
                'parameters' => array_map(
                    fn ($t) => ['type' => 'text', 'text' => $t],
                    $params
                ),
            ]];
        } else {
            // Wa API: omit "components" key entirely when there are zero parameters
            $components = null;
        }
    }

    // --- Create a message row (queued) ---
    /** @var \App\Models\Message $msg */
    $msg = \App\Models\Message::create([
        'id'              => (string) \Illuminate\Support\Str::ulid(),
        'conversation_id' => $conv->id,
        'direction'       => 'out',
        'type'            => 'template',
        'body'            => $data['body'] ?? $name, // store template name in body for quick preview
        'send_status'     => 'queued',
        'metadata'        => [
            'language'    => $lang,
            'template_id' => $tpl?->id,
            'components'  => $components,
        ],
    ]);

    try {
        // --- Send via Graph API ---
        $res = app(\App\Services\WhatsAppService::class)
            ->sendTemplate($to, $name, $lang, $components ?? []);

        $wamid = \Illuminate\Support\Arr::get($res, 'messages.0.id');
        $whatsappTimestamp = \Illuminate\Support\Arr::get($res, 'messages.0.timestamp');
    
    	$timestampValue = null;
        if ($whatsappTimestamp) {
            $timestampValue = \Illuminate\Support\Carbon::createFromTimestamp((int) $whatsappTimestamp, 'Asia/Dubai');
        }

        $msg->update([
            'send_status' => 'sent',
            'sent_at'     => now(),
            'wamid'       => $wamid,
            'whatsapp_timestamp' => $timestampValue,
        ]);

        $conv->update([
			'last_message_at' => $timestampValue ?? \Carbon\Carbon::now('Asia/Dubai'),
            'last_body'       => $name, // last preview
        ]);
    } catch (\Throwable $e) {
        $msg->update([
            'send_status'   => 'failed',
            'error_message' => $e->getMessage(),
        ]);
        throw $e;
    }

    return response()->json([
        'ok'              => true,
        'message_id'      => $msg->id,
        'conversation_id' => $conv->id,
    ]);
}













public function template(Request $r)
    {
        $data = $r->validate([
            // one of these is required
            'conversation_id' => 'nullable|required_without:to|integer|exists:conversations,id',
            'to'              => 'nullable|required_without:conversation_id|string',

            // template: by id or by name
            'template_id'     => 'nullable|integer|exists:wa_templates,id',
            'name'            => 'nullable|required_without:template_id|string',

            'lastname'        => 'nullable|string',
            'language'        => 'nullable|string|max:10',

            // body params
            'params'          => 'sometimes|array',
            'params.*'        => 'string',

            // dynamic URL button params, index => value (e.g. {"0":"A123"})
            'button_params'   => 'sometimes|array',
            'button_params.*' => 'string',

            // power users can pass full WA components; if present we wont build
            'components'      => 'sometimes|array',

            'body'            => 'nullable|string',
        ]);

        return DB::transaction(function () use ($data) {

             //----------------- Resolve recipient & open conversation ----------------- 
            if (!empty($data['conversation_id'])) {
                // @var Conversation $conv 
                $conv = Conversation::lockForUpdate()->findOrFail($data['conversation_id']);
                $authUser = auth()->user();
                $tenantId = (int) ($authUser?->tenant_id ?: app(TenantContext::class)->tenantId() ?: 0);

                $contact = Contact::withoutGlobalScope('tenant')
                    ->where('id', (int) $conv->contact_id)
                    ->when($tenantId > 0, fn ($q) => $q->where('tenant_id', $tenantId))
                    ->firstOrFail();
                $to = preg_replace('/\D+/', '', ($contact->phone_e164 ?: $contact->wa_id));
            } else {
                $to = preg_replace('/\D+/', '', (string) $data['to']);

                $authUser = auth()->user();
                $tenantId = (int) ($authUser?->tenant_id ?: app(TenantContext::class)->tenantId() ?: 0);

                $contactLookup = ['wa_id' => $to];
                if ($tenantId > 0) {
                    $contactLookup['tenant_id'] = $tenantId;
                }

                $contact = Contact::firstOrCreate(
                    $contactLookup,
                    [
                        'tenant_id'   => $tenantId > 0 ? $tenantId : null,
                        'phone_e164'  => $to,
                        'name'        => $data['name'] ?? null,
                        'lastname'    => $data['lastname'] ?? null,
                        'locale'      => $data['language'] ?? 'en',
                        'source_id'   => 'whatsapp:' . $to,
                        'status'      => 'active',
                        'language'    => $data['language'] ?? 'en',
                    ]
                );

                if (empty($contact->source_id) || empty($contact->status) || ($tenantId > 0 && empty($contact->tenant_id))) {
                    $contact->fill([
                        'tenant_id' => $contact->tenant_id ?: ($tenantId > 0 ? $tenantId : null),
                        'source_id' => $contact->source_id ?: ('whatsapp:' . $to),
                        'status' => $contact->status ?: 'active',
                    ])->save();
                }

                $departmentId = $authUser?->department_id;
                $assignedTo   = $authUser?->id;

                // Reuse an OPEN conversation if exists; else create new open one
                $convQuery = Conversation::where('contact_id', $contact->id)
                    // ->where('status', 'open')
                    ->lockForUpdate();
                if ($tenantId > 0) {
                    $convQuery->where('tenant_id', $tenantId);
                }
                $conv = $convQuery->first();

                if (!$conv) {
                    $conv = Conversation::create([
                        'tenant_id'     => $tenantId > 0 ? $tenantId : null,
                        'contact_id'    => $contact->id,
                        'department_id' => $departmentId,
                        'assigned_to'   => $assignedTo,
                        'status'        => 'open',
                    ]);
                } elseif ($tenantId > 0 && empty($conv->tenant_id)) {
                    $conv->tenant_id = $tenantId;
                    $conv->save();
                }
            }
	
	// Insert initiate message when Agent sends initial template to the customer in the timeline (Thishan)
	if($conv->wasRecentlyCreated) {
    	$initiate = Message::updateOrCreate([
                        // set a ULID only on create — updateOrCreate will ignore this if row exists
                        'id'              => (string) Str::ulid(),
                        'conversation_id' => $conv->id,
                        'direction'       => 'out',
                        'type'            => 'initiate',
                        'body'            => auth()->user()->name . " " . auth()->user()->lastname,
                        'metadata'        => [],
                        'send_status'     => 'delivered',
                        'delivered_at'    => null,                	
       ]);
    } else {  

    	if($conv) {
        // If the conv is currently resolved, assign currnt user/agent and move to agent's department
        	$this->assign->resumeFromResolved($conv, auth()->user()->department_id, auth()->user()->id, "Agent sent template");
    	}
    }
        
        	if('awaiting' == $conv->status){
            	$conv->status = 'open';
            }
        	$conv->last_agent_reply_at = \Carbon\Carbon::now('Asia/Dubai');
        	$conv->save();

            // ----------------- Template meta -----------------
            // @var WaTemplate|null $tpl 
            $tpl  = !empty($data['template_id']) ? WaTemplate::findOrFail($data['template_id']) : null;
            $name = $tpl->name ?? $data['name'];
            $lang = $tpl->language ?? ($data['language'] ?? 'en'); // pass through exact code when known

            // ----------------- Build components ----------------- 
            $components = $data['components'] ?? null;

            if ($components === null) {
                $components = [];

                $params = array_values($data['params'] ?? []);

                // If you store expected body placeholder count, enforce it
                if ($tpl && $tpl->placeholders !== null) {
                    if (count($params) !== (int) $tpl->placeholders) {
                        return response()->json([
                            'message' => "Template expects {$tpl->placeholders} body parameter(s), got " . count($params)
                        ], 422);
                    }
                }

                if (count($params) > 0) {
                
                	// // Original Working code with positional params
                    $components[] = [
                        'type'       => 'body',
                        'parameters' => array_map(fn ($t) => ['type' => 'text', 'text' => $t], $params),
                    ];
                     
                	// Thishan - 2025/10/18 ( replaced for above code to handle named and positional param types.
                    // $mappedParams = [];
                    // if($tpl->parameter_format == 'named') {
                    //     foreach ($data['params'] as $key => $t) {
                    //         $mappedParams[$key] = ['type' => 'text', 'text' => $t];
                    //     }
                    // } else {
                    //     $mappedParams = array_map(fn ($t) => ['type' => 'text', 'text' => $t], $params);
                    // }
                    // $components[] = [
                    //     'type'       => 'body',
                    //     'parameters' => $mappedParams,
                    // ];
                }

                // Map dynamic URL button params (index => value) if provided
                if (!empty($data['button_params'])) {
                    foreach ($data['button_params'] as $index => $value) {
                        if ($value === null || $value === '') continue;
                        $components[] = [
                            'type'       => 'button',
                            'sub_type'   => 'url',
                            'index'      => (string) $index, // "0", "1", ...
                            'parameters' => [
                                ['type' => 'text', 'text' => (string) $value],
                            ],
                        ];
                    }
                }
            
            $isFlowTemplate = false;
            $flowData = array();
			$coreJson = $tpl->core_json ?? [];
            $flowHeader = "";// "How did we do?";
            $flowBody = "";//"Thank you for ordering from *800 PHARMACY*. \n\nWe value your feedback \ud83d\ude4f\n\nPlease rate us by clicking the button below to let us know how we can continue to improve.";
            $flowFooter = "";//"Thank You :)";
            
            // 🔹 Detect if it's a Flow template
            if (!empty($coreJson['components'])) {
                foreach ($coreJson['components'] as $component) {
                    if (isset($component['buttons'])) {
                        foreach ($component['buttons'] as $btnIndex => $btn) {
                            if (strtoupper($btn['type']) === 'FLOW') {
                                $isFlowTemplate = true;
                            	$flowData = $btn;
                            }
            					// if(strtoupper($btn['type']) === 'BODY') {        
            					// $flowBody = $btn['text'] ?? "";
            					// }
            					// if(strtoupper($btn['type']) === 'FOOTER') {        
            					// $flowFooter = $btn['text'] ?? "";
            					// }
                        }
                    }
                	if("HEADER" == strtoupper($component['type'])) {
                    	$flowHeader = $component['text'];
                    }
                	if("BODY" == strtoupper($component['type'])) {
                    	$flowBody = $component['text'];
                    }
                	if("FOOTER" == strtoupper($component['type'])) {
                    	$flowFooter = $component['text'];
                    }
                }
            }
            
            //return json_encode($components);

                // If no params at all, omit the key entirely
                if (empty($components)) {
                    $components = null;
                }
            } else {
                // Normalize empty array to null, to avoid sending "components: []"
                if ($components === []) {
                    $components = null;
                }
            }

            // ----------------- Persist message (queued) ----------------- 
            // @var Message $msg 
            $msg = Message::create([
                'id'              => (string) Str::ulid(),
                'conversation_id' => $conv->id,
                'direction'       => 'out',
                'type'            => 'template',
                'body'            => $data['body'] ?? $name,    // quick preview
                'send_status'     => 'queued',
                'metadata'        => [
                    'language'    => $lang,
                    'template_id' => $tpl?->id,
                    'components'  => $components,
                ],
            ]);
//return json_encode($components);
            // ----------------- Send via service ----------------- 
            try {
                // @var WhatsAppService $svc 
                $svc  = app(WhatsAppService::class);
            	if($isFlowTemplate){
                	$res  = $svc->sendFlowTemplate($to, $name, $lang, $flowHeader, $flowBody, $flowFooter, $flowData);
            	}else{
                	$res  = $svc->sendTemplate($to, $name, $lang, $components ?? []);
            	}
                $wamid = Arr::get($res, 'messages.0.id');
                $whatsappTimestamp = Arr::get($res, 'messages.0.timestamp');
            
           	$timestampValue = null;
        	if ($whatsappTimestamp) {
            	$timestampValue = \Illuminate\Support\Carbon::createFromTimestamp((int) $whatsappTimestamp, 'Asia/Dubai');
        	}

        	$msg->update([
            	'send_status' => 'sent',
            	'sent_at'     => now(),
            	'wamid'       => $wamid,
            	'whatsapp_timestamp' => $timestampValue,
        	]);
            

                // close the conversation with resolved status for the feedback_survey template
                // Thishan 2025/10/24
                if('feedback_survey' === $name) {
                    $agentName = implode(' ', [auth()->user()->name, auth()->user()->lastname]);
                    $conv->resolution_code = "Feedback survey sent";
                    $conv->resolution_summary = null;//"Agent {$agentName} sent a feedback survey template to the customer.";
                    $conv->resolved_at = now();
                    $conv->status = "resolve";
                	$conv->last_message_at = now();
                	// $conv->last_body = $name;
                    $conv->save();
                    $m = new Message([
                        'id'              => (string) Str::ulid(),
                        'conversation_id' => $conv->id,
                        'direction'       => 'out',
                        'type'            => 'resolve',
                        'body'            => $agentName,
                        'send_status'     => 'read',          // queued -> sent -> delivered -> read
                        'metadata'        => array_filter([
                            'resolved_by_id' => auth()->user()->id,
                            'resolved_by_name' => $agentName,
                            'resolution_code' => "Feedback survey sent",
                            'resolution_summary' => "{$agentName} sent a feedback survey template to the customer."
                        ]),
                    ]);
                	$m->save();
                } else {
                	$conv->update([
                    	'last_message_at' => \Carbon\Carbon::now('Asia/Dubai'),
                    	'last_body'       => $name,
                	]);
                }

                return response()->json([
                    'ok'              => true,
                    'message_id'      => $msg->id,
                    'conversation_id' => $conv->id,
                ]);

            } catch (\Throwable $e) {
                $msg->update([
                    'send_status'   => 'failed',
                    'error_message' => $e->getMessage(),
                ]);
                throw $e;
            }
        });
    }











public function interactiveListAuto(Request $r)
{
    $data = $r->validate([
        'conversation_id' => 'nullable|required_without:to|integer|exists:conversations,id',
        'to'              => 'nullable|required_without:conversation_id|string',
        'name'            => 'nullable|string',
        'lastname'        => 'nullable|string',
    ]);

    abort_unless(($data['conversation_id'] ?? null) || ($data['to'] ?? null), 422, 'to or conversation_id required');

    // ---------- Resolve conversation & recipient ----------
    [$conv, $to] = DB::transaction(function () use ($data) {
        if (!empty($data['conversation_id'])) {
            $conv = Conversation::lockForUpdate()->with('contact')->findOrFail($data['conversation_id']);
            $to   = $conv->contact?->phone_e164 ?? $conv->contact?->wa_id;
        } else {
            $digits  = preg_replace('/\D+/', '', (string) $data['to']);
            $contact = Contact::firstOrCreate(
                ['wa_id' => $digits],
                ['phone_e164' => $digits, 'name' => $data['name'] ?? null, 'lastname' => $data['lastname'] ?? null, 'locale' => 'en']
            );
            $conv = Conversation::firstOrCreate(
                ['contact_id' => $contact->id, 'status' => 'open'],
                [
                    'department_id' => optional(auth()->user())->department_id,
                    'assigned_to'   => optional(auth()->user())->id,
                ]
            );
            $to = $contact->phone_e164 ?? $contact->wa_id;
        }

        // If resolved, resume to current agent’s dept (optional)
        if ($conv && method_exists($this->assign, 'resumeFromResolved')) {
        
        	$deptId = auth()->check() ? auth()->user()->department_id : $conv->department_id;
			$agentId = auth()->check() ? auth()->user()->id : null;

			if ($deptId) {
    			$this->assign->resumeFromResolved($conv, $deptId, $agentId, "Agent sent interactive list (auto)");
			}
        
            //$this->assign->resumeFromResolved($conv, optional(auth()->user())->department_id, optional(auth()->user())->id, "Agent sent interactive list (auto)");
        }

        return [$conv, $to];
    });

    // ---------- Build the department list automatically ----------
    // 1) Get active departments
    $departments = Department::query()
        ->where('is_active', 1)
        ->where('tenant_id', $conv->tenant_id)
        ->orderBy('is_default', 'desc')   // put default (if any) first
        ->orderBy('name')
        ->get();

    $rows = [];

    foreach ($departments as $dept) {
        // (A) Working-hours check (department local time)
        // Add Department::isOpenAt($when) if you haven't:
        // - casts: 'working_hours' => 'array', 'closures' => 'array'
        // - timezone string in column 'timezone' (e.g., 'Asia/Dubai')
        if (method_exists($dept, 'isOpenAt')) {
            if (! $dept->isOpenAt()) {
                continue;
            }
        } else {
            // Fallback: assume open if no helper exists
            // (recommended: implement isOpenAt on Department)
        }

        // (C) Add to WhatsApp list rows
        $rows[] = [
            'id'          => "dept:{$dept->id}",
            'title'       => $conv->conversation_language === 'ar' ? ($dept->name_ar ?: $dept->name) : $dept->name,
            'description' => $conv->conversation_language === 'ar' ? null : ($dept->description ?: null),
        ];
    }

    $resolvedTenantId = (int) ($conv->tenant_id
        ?? app(\App\Services\Tenancy\TenantContext::class)->tenantId()
        ?? optional(auth()->user())->tenant_id
        ?? 0);
    $tenantSlug = (string) (SaasTenant::query()->where('id', $resolvedTenantId)->value('slug') ?? '');
    $phoneDigits = preg_replace('/\D+/', '', (string) $to);

    $selfServiceRows = [];
    if (in_array($tenantSlug, ['digitrack', 'fast-logistics'], true)) {
        $vehicleCount = DemoVehicle::query()
            ->where('tenant_id', $resolvedTenantId)
            ->where('phone_e164', $phoneDigits)
            ->count();
        $selfServiceRows[] = [
            'id' => 'demo:vehicles',
            'title' => 'Vehicle Information',
            'description' => $vehicleCount > 0 ? "View {$vehicleCount} registered vehicles" : 'View your registered vehicles',
        ];
    }

    if ($tenantSlug === 'fast-logistics') {
        $shipmentCount = DemoShipment::query()
            ->where('tenant_id', $resolvedTenantId)
            ->where('phone_e164', $phoneDigits)
            ->count();
        $selfServiceRows[] = [
            'id' => 'demo:shipments',
            'title' => 'Shipment Status',
            'description' => $shipmentCount > 0 ? "Track {$shipmentCount} shipments" : 'Track your shipments',
        ];
    }

    // If none are available, you can either:
    if (empty($rows) && empty($selfServiceRows)) {
        // 1) Send a simple message
        $settings=\App\Services\MaestroSupportSettings::forTenant($resolvedTenantId);
        app(WhatsAppService::class)->sendText($to, $conv->conversation_language === 'ar' ? $settings['closed_ar'] : $settings['closed_en']);
        return response()->json(['ok' => true, 'message' => 'no-available-departments']);
        // Or 2) show a list of all departments (closed ones) with a note — your call.
    }

    // Ensure all descriptions are within WhatsApp limits
$rows = array_map(function ($row) {
    // WhatsApp limits
    $maxTitleLength = 24;
    $maxDescriptionLength = 72;

    if (isset($row['title']) && mb_strlen($row['title']) > $maxTitleLength) {
        $row['title'] = mb_substr($row['title'], 0, $maxTitleLength - 3) . '...';
    }

    if (isset($row['description']) && mb_strlen($row['description']) > $maxDescriptionLength) {
        $row['description'] = mb_substr($row['description'], 0, $maxDescriptionLength - 3) . '...';
    }

    return $row;
}, $rows);
    $sections = [];
    if (!empty($rows)) {
        $sections[] = ['title' => $conv->conversation_language === 'ar' ? 'الأقسام' : 'Departments', 'rows' => $rows];
    }
    if (!empty($selfServiceRows)) {
        $sections[] = ['title' => 'Quick Self-Service', 'rows' => $selfServiceRows];
    }

    $arabic = $conv->conversation_language === 'ar';
    $settings = \App\Services\MaestroSupportSettings::forTenant($resolvedTenantId);
    $menuBody = $arabic ? $settings['menu_ar'] : $settings['menu_en'];
    $menuButton = $arabic ? 'عرض الخيارات' : 'View options';
    $menuHeader = $arabic ? 'أهلاً وسهلاً' : 'Hello and welcome';

    // ---------- Persist local message (queued) ----------
    $msg = Message::create([
        'id'              => (string) Str::ulid(),
        'conversation_id' => $conv->id,
        'direction'       => 'out',
        'type'            => 'interactive',
        //'body'            => 'Please choose a department so we can quickly connect you with the right team and assist you faster:',
        'body'            => $menuBody,
        'send_status'     => 'queued',
        'metadata'        => [
            'interactive' => [
                'type'     => 'list',
                'button'   => $menuButton,
                //'header'   => ['type' => 'text', 'text' => 'Support'],
                'header'   => ['type' => 'text', 'text' => $menuHeader],
                'footer'   => ['text' => 'Thanks contacting us'],
                'sections' => $sections,
            ],
        ],
    ]);

    // ---------- Send via WA API ----------

    try {
    
    
        $wa   = app(WhatsAppService::class);
        $resp = $wa->sendInteractiveList(
            toE164:    $to,
            sections:  $sections,
            // bodyText:  'Please choose a department so we can quickly connect you with the right team and assist you faster:',
        	bodyText: $menuBody,
            buttonText: $menuButton,
            //header:    ['type' => 'text', 'text' => 'Support'],
            header:    ['type' => 'text', 'text' => $menuHeader],
            footer:    ['text' => ''],
        );

        $wamid = Arr::get($resp, 'messages.0.id');
        $whatsappTimestamp = Arr::get($resp, 'messages.0.timestamp');
    
     	$timestampValue = null;
        if ($whatsappTimestamp) {
            $timestampValue = \Illuminate\Support\Carbon::createFromTimestamp((int) $whatsappTimestamp, 'Asia/Dubai');
        }

        $msg->update([
            'send_status' => 'sent',
            'sent_at'     => now(),
            'wamid'       => $wamid,
            'whatsapp_timestamp' => $timestampValue,
        ]);

        $conv->update([
            'last_message_at' => now(),
            'last_body'       => '[interactive list]',
        	'awaiting_dept' => 1,
        	'last_menu_sent_at' => now()
        ]);
    

        return response()->json(['ok' => true, 'message_id' => $msg->id, 'conversation_id' => $conv->id]);

    } catch (\Throwable $e) {
        $msg->update(['send_status' => 'failed', 'error_message' => $e->getMessage()]);
        throw $e;
    }
}


    /**
     * Forward a message to one or more conversations.
     */
    public function forward(Request $r)
    {
        $data = $r->validate([
            'message_id' => 'required|string|exists:messages,id',
            'conversation_ids' => 'required|array|min:1',
            'conversation_ids.*' => 'integer|exists:conversations,id',
        ]);

        $originalMessage = Message::findOrFail($data['message_id']);
        $targetConversations = Conversation::whereIn('id', $data['conversation_ids'])->get();

        // Ensure none of the target conversations are the same as the original
        $invalidIds = $targetConversations->filter(fn($conv) => $conv->id == $originalMessage->conversation_id)->pluck('id');
        if ($invalidIds->isNotEmpty()) {
            return response()->json(['error' => 'Cannot forward to the same conversation: ' . $invalidIds->implode(', ')], 400);
        }

        $forwardedMessageIds = [];

        DB::transaction(function () use ($originalMessage, $targetConversations, &$forwardedMessageIds) {
            foreach ($targetConversations as $targetConversation) {
                // Create a new message in the target conversation
                $forwardedMessage = new Message([
                    'id' => (string) Str::ulid(),
                    'conversation_id' => $targetConversation->id,
                    'direction' => 'out',
                    'type' => $originalMessage->type,
                    'body' => $originalMessage->body,
                    'send_status' => 'queued',
                    'metadata' => array_merge($originalMessage->metadata ?? [], [
                        'forwarded_from' => $originalMessage->id,
                        'original_conversation_id' => $originalMessage->conversation_id,
                    ]),
                ]);

                if ($originalMessage->media) {
                    // If it's a media message, copy the media
                    $media = Media::where('message_id', $originalMessage->id)->first();
                    if ($media) {
                        $newMedia = $media->replicate();
                        $newMedia->message_id = $forwardedMessage->id;
                        $newMedia->save();
                        $forwardedMessage->metadata['media'] = $media->toArray();
                    }
                }

                $forwardedMessage->save();
                $forwardedMessageIds[] = $forwardedMessage->id;

                // Dispatch job to send the forwarded message
                if ($forwardedMessage->type === 'text') {
                    SendWaTextJob::dispatch($forwardedMessage->id);
                } elseif (in_array($forwardedMessage->type, ['image', 'document', 'audio', 'video', 'sticker'])) {
                    // Assuming media job can handle forwarded media
                    SendWaMediaJob::dispatch(
                        messageId: $forwardedMessage->id,
                        to: $targetConversation->contact->phone_e164 ?? $targetConversation->contact->wa_id,
                        type: $forwardedMessage->type,
                        caption: $forwardedMessage->body,
                        filename: $forwardedMessage->metadata['media']['filename'] ?? null,
                        filePath: null, // Need to handle file path
                        fileMime: $forwardedMessage->metadata['media']['mime'] ?? null,
                        link: $forwardedMessage->metadata['media']['url'] ?? null
                    );
                }

                // Update target conversation
                $targetConversation->last_agent_reply_at = now();
                $targetConversation->save();
            }
        });

        return response()->json([
            'ok' => true,
            'message' => 'Message forwarded successfully to ' . count($targetConversations) . ' conversation(s)',
            'forwarded_message_ids' => $forwardedMessageIds
        ]);
    }



}
