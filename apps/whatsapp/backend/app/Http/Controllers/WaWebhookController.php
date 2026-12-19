<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\{Contact, Conversation, Department, User, Message, DemoVehicle, DemoShipment, AiSetting};
use App\Models\SaasTenant;
use App\Jobs\DownloadWaMedia;



use App\Services\{WhatsAppService, RouterService, AssignmentService};
use App\Services\FeatureGate;
use App\Services\CRM\LeadLinkService;
use App\Services\Tenancy\TenantContext;
use App\Services\Tenancy\TenantDatabaseManager;
use App\Services\Tenancy\TenantRoutingService;
use App\Services\Tenancy\TenantWhatsAppConfig;
use App\Services\WebhookIngestService;
use App\Http\Controllers\WaSendController;
use App\Jobs\AssignIfNoDept;
use App\Jobs\HandleInboundAiBotReply;
use App\Jobs\HandleLogistiDepartmentAiReply;


class WaWebhookController extends Controller
{

    const TRACK_MY_ORDER_DEPT_ID = 9;

    public function __construct(
        private AssignmentService $assign,
        private LeadLinkService $leadLinkService,
        private WebhookIngestService $webhookIngestService,
        private TenantContext $tenantContext,
        private TenantDatabaseManager $tenantDatabaseManager,
        private TenantWhatsAppConfig $tenantWhatsAppConfig,
        private TenantRoutingService $tenantRoutingService
    ) {}
    /**
     * GET /wa/webhook (verification handshake from Meta)
     */
    public function verify(Request $r)
    {
        // Support both underscore and dot query keys
        $verifyToken = $r->query('hub_verify_token')
            ?? $r->query('hub.verify_token');

        $challenge = $r->query('hub_challenge')
            ?? $r->query('hub.challenge');

        $resolved = $this->tenantWhatsAppConfig->forVerifyToken((string) $verifyToken);
        if ($verifyToken !== null && hash_equals((string) $resolved['verify_token'], (string) $verifyToken)) {
            return response($challenge, 200);
        }

        return response('Invalid verify token', 403);
    }

    /**
     * POST /wa/webhook (actual events)
     */
    public function handle(Request $r)
    {
        $raw = $r->getContent();
        // Log raw JSON once (avoids Monolog deep-normalization truncation)
        Log::info('WA IN RAW: ' . $raw);

        $data  = json_decode($raw, true) ?? [];
        $value = data_get($data, 'entry.0.changes.0.value');
        $phoneNumberId = (string) data_get($value, 'metadata.phone_number_id', '');
        $resolvedConfig = $this->tenantWhatsAppConfig->forPhoneNumberId($phoneNumberId);
        $resolvedTenantId = $this->tenantRoutingService->resolveTenantId(
            is_array($value) ? $value : [],
            is_array(data_get($value, 'messages.0')) ? data_get($value, 'messages.0') : [],
            $phoneNumberId
        );
        $tenantId = (int) ($resolvedTenantId ?? $resolvedConfig['tenant_id'] ?? $this->tenantContext->tenantId() ?? 0);

        if ($tenantId > 0) {
            $tenant = SaasTenant::query()->find($tenantId);
            if ($tenant) {
                $this->tenantContext->setTenant($tenant);
                $this->tenantDatabaseManager->configureForTenant($tenant);
            }
        }

        $acceptedPayload = $this->webhookIngestService->claimEvent(
            provider: 'whatsapp',
            tenantId: $tenantId,
            messageId: '__payload__',
            payload: [
                'kind' => 'payload',
                'entry' => data_get($data, 'entry', []),
            ]
        );

        if (!$acceptedPayload) {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }
    
    	$processedMessageCount = 0;

    	Log::info("Mesage Count: " . count(data_get($value, 'messages', [])));
        /* =========================
         * inbound messages (from user)
         * ========================= */
        foreach ((array) data_get($value, 'messages', []) as $msg) {
            $from  = (string) data_get($msg, 'from');     // customer E.164 / WA ID
            $wamid = (string) data_get($msg, 'id');       // new message id (not present for reaction target)
            $type  = (string) data_get($msg, 'type');     // text|image|document|reaction|interactive|...
            $ts    = Carbon::createFromTimestampUTC((int) ($msg['timestamp'] ?? time()))->timezone('Asia/Dubai');

            $messageId = $wamid !== '' ? $wamid : ($from !== '' ? "{$from}:{$type}:{$ts->timestamp}" : null);
            $acceptedMessage = $this->webhookIngestService->claimEvent(
                provider: 'whatsapp',
                tenantId: $tenantId,
                messageId: $messageId,
                payload: [
                    'kind' => 'message',
                    'message' => $msg,
                ]
            );

            if (!$acceptedMessage) {
                continue;
            }

            /* ---- reactions ---- */
            if ($type === 'reaction') {
                $targetWamid = (string) data_get($msg, 'reaction.message_id'); // the message being reacted TO
                $emoji       = (string) data_get($msg, 'reaction.emoji');
                $action      = (string) data_get($msg, 'reaction.action');     // reacted|removed

                DB::transaction(function () use ($from, $targetWamid, $emoji, $action, $ts) {
                    if ($target = Message::where('wamid', $targetWamid)->lockForUpdate()->first()) {
                        $meta = $target->metadata ?? [];
                        $meta['reactions'] = $meta['reactions'] ?? [];

                        if ($action === 'removed') {
                            unset($meta['reactions'][$from]);
                        } else {
                            $meta['reactions'][$from] = [
                                'emoji' => $emoji,
                                'ts'    => $ts->toIso8601String(),
                            ];
                        }

                        $target->metadata = $meta;
                        $target->save();

                        // (optional) broadcast event to your UI
                        // event(new \App\Events\MessageReactionUpdated($target->id, $from, $emoji, $action));
                    }
                });

                // Done with this message payload
                continue;
            }

            // Phase-1 personal-number bridge inbound:
            // Agent personal number reply -> relay to customer via system number.
            if (in_array($type, ['text', 'image', 'video', 'audio', 'document', 'sticker'], true)) {
                $bridged = $this->handleInboundPersonalAgentMessage(
                    from: (string) $from,
                    tenantId: $tenantId,
                    type: (string) $type,
                    inboundMessage: (array) $msg
                );
                if ($bridged) {
                    continue;
                }
            }

            /* ---- normal inbound message ---- */
            DB::transaction(function () use ($from, $wamid, $type, $msg, $ts, $processedMessageCount, $tenantId) {

                // upsert contact
                $contactLookup = ['wa_id' => $from];
                if ($tenantId > 0) {
                    $contactLookup['tenant_id'] = $tenantId;
                }

                $contact = Contact::firstOrCreate(
                    $contactLookup,
                    [
                        'tenant_id' => $tenantId > 0 ? $tenantId : null,
                        'phone_e164' => $from,
                        'name' => null,
                        'locale' => 'en',
                        'source_id' => 'whatsapp:' . $from,
                        'status' => 'active',
                    ]
                );

                if (empty($contact->source_id) || empty($contact->status) || ($tenantId > 0 && empty($contact->tenant_id))) {
                    $contact->fill([
                        'tenant_id' => $contact->tenant_id ?: ($tenantId > 0 ? $tenantId : null),
                        'source_id' => $contact->source_id ?: ('whatsapp:' . $from),
                        'status' => $contact->status ?: 'active',
                    ])->save();
                }

                // single open conversation per contact per tenant (modify policy if needed)
                $convQuery = Conversation::query()->where('contact_id', $contact->id);
                if ($tenantId > 0) {
                    $convQuery->where('tenant_id', $tenantId);
                }
                $conv = $convQuery->first();
                if (!$conv) {
                    $conv = Conversation::create([
                        'tenant_id' => $tenantId > 0 ? $tenantId : null,
                        'contact_id' => $contact->id,
                        'status' => 'open',
                    ]);
                } elseif ($tenantId > 0 && empty($conv->tenant_id)) {
                    $conv->tenant_id = $tenantId;
                    $conv->save();
                }

                // Keep CRM linkage intact in inbound flow.
                if (!empty($conv->contact_id)) {
                    $this->leadLinkService->findOrCreateOpenLeadForConversation($conv, auth()->user());
                }

//                 // upsert contact
//                 $contact = Contact::firstOrCreate(
//                     ['wa_id' => $from],
//                     ['phone_e164' => $from, 'name' => null, 'locale' => 'en']
//                 );

//                 // // single open conversation per contact (modify to your policy)
//                 // $conv = Conversation::firstOrCreate(
//                 //     ['contact_id' => $contact->id],
//                 //     ['status' => 'open'] //'department_id' => 1,
//                 // );
            
            

//         // Ensure only one open conversation per contact
//         $conv = Conversation::where('contact_id', $contact->id)
//             ->where('status', 'open')
//             ->first();

//         if (!$conv) {
//             $conv = Conversation::create([
//                 'contact_id' => $contact->id,
//                 'status' => 'open',
//             ]);
//         }

            	$isResolved = false;
            	$flag24HourPastCustomerMsg = false;
            	if( (!$conv->last_agent_reply_at || $conv->last_agent_reply_at < now()->subHours(24)) && (!$conv->last_customer_message_at || $conv->last_customer_message_at < now()->subHours(24))) {
                //if(!$conv->last_customer_message_at || $conv->last_customer_message_at < now()->subHours(24)) {
                	Log::warning('WA 24 Delay cust response.');
                	$conv->status = 'resolve';
                    $conv->save();
                }

                // Keep previous timestamps for stale-window checks before we update with current inbound.
                $previousLastMessageAt = $conv->last_message_at;
                $previousCustomerMessageAt = $conv->last_customer_message_at;

            	 $conv->last_customer_message_at = $ts;
            	 //$conv->last_customer_message_at = now();
            
                // Move previously resolved conversation back to "Open" queue for starting new session with customer (Thishan)
                // if ("resolve" === $conv->status) {
                //     $conv->status = 'open';
                //     $conv->department_id = 1;
                //     $conv->assigned_to = null;
                // 	$isResolved = true;
                // }
            


                $extractedMetaData = $this->extractMetadata($type, $msg);
                // Meta includes attribution on the incoming message, independently of its type.
                $referral = data_get($msg, 'referral');
                if (is_array($referral)) {
                    $extractedMetaData['referral'] = array_filter(\Illuminate\Support\Arr::only($referral, ['source_id', 'source_type', 'source_url', 'headline', 'body', 'ctwa_clid']), fn ($value) => is_string($value) && $value !== '');
                }
                $interactiveType = null;
                if("interactive" === $type) {
                    $interactive = $extractedMetaData ?? null;
                	if($extractedMetaData && isset($extractedMetaData['interactive']['type']) && $extractedMetaData['interactive']['type']){
                    	$interactiveType = $extractedMetaData['interactive']['type'] ?? null;
                	}
                }
            
                if (in_array((string) $conv->status, ['resolve', 'resolved', 'close', 'closed'], true)) {
                    $shouldInitialize = true;
                   	Log::info("Resolved Type: ".json_encode($msg));
                    if("interactive" === $type) {
                        $interractiveMetadata = data_get($msg, 'interactive');
                        Log::info("Interactive Metadata: ".json_encode($interractiveMetadata));
                    	if("nfm_reply"===$interractiveMetadata['type']) {
                        	$shouldInitialize = false;
                        }	
                    }
                    if($shouldInitialize) {
                    	// Log::info("Re-opening resolved conversation for new message.");
                        $conv->resolved_from_dept_id = $conv->department_id;
                        $conv->status = 'open';
                        // Keep previous assignment context so customer can be routed
                        // back to the last serving agent when requested.
                    	$conv->awaiting_dept = 0;
                    	$conv->save();
                        $isResolved = true;
                    }
                }

                // Insert chat initiated message for timeline (Thishan)
                if ($conv->wasRecentlyCreated || $isResolved) {//!$conv->assigned_to && 
                    $initiate = Message::updateOrCreate([
                        // set a ULID only on create — updateOrCreate will ignore this if row exists
                        'id'              => (string) Str::ulid(),
                        'conversation_id' => $conv->id,
                        'direction'       => 'out',
                        'type'            => 'initiate',
                        'body'            => "Customer",
                        'metadata'        => [],
                        'send_status'     => 'delivered',
                        'delivered_at'    => $ts,
                    ]);
                }

                // // create-or-update by wamid (idempotent)
                // $m = Message::updateOrCreate(
                //     ['wamid' => $wamid],
                //     [
                //         // set a ULID only on create — updateOrCreate will ignore this if row exists
                //         'id'              => (string) Str::ulid(),
                //         'conversation_id' => $conv->id,
                //         'direction'       => 'in',
                //         'type'            => $type,
                //         'body'            => $type === 'text' ? data_get($msg, 'text.body') : null,
                //         'metadata'        => $this->extractMetadata($type, $msg),
                //         'send_status'     => 'delivered',
                //         'delivered_at'    => $ts,
                //     ]
                // );
                // Log::warning('WA incoming msg saved');
            
            
                $bodyText = null;
                if($type === 'text') {
                    $bodyText = data_get($msg, 'text.body');
                } elseif (in_array($type, ['image', 'video'])) {
                    $bodyText = data_get($msg, "$type.caption");
                }
                else if("interactive" === $type) {
                    $interactive = $extractedMetaData ?? null;
                	Log::info('interactive respobse message: ', $interactive['interactive']);
                    if ($extractedMetaData && isset($extractedMetaData['interactive']['type']) && $extractedMetaData['interactive']['type'] === 'nfm_reply') {
                        // Step 1: Decode nested JSON
                    	$interactive = $extractedMetaData['interactive'] ?? null;
                        $response = json_decode($interactive['response_json'], true);

                        // Step 2: Extract fields
                        $rating = $response['screen_0_HOW_WOULD_YOU_RATE_US_0'] ?? null;
                        $feedback = $response['screen_0_How_can_we_improve_1'] ?? null;

                        // Step 3: Clean up rating string
                        // "4_⭐️⭐️⭐️⭐️⭐️_–_Outstanding" → "4 ⭐️⭐️⭐️⭐️⭐️ – Outstanding"
                        //$ratingFormatted = str_replace(['_', '\\u'], [' ', ''], $rating);
                    	$ratingFormatted = preg_replace('/^\d+\s*/', '', str_replace(['_', '\\u'], [' ', ''], $rating));

                        // Step 4: Build a single readable message
                        $formattedMessage = "Feedback Received";
                        // $formattedMessage .= "Rating: {$ratingFormatted}\n";
                        // $formattedMessage .= "Comment: {$feedback}";
                        $bodyText = $formattedMessage;
                    }
                }

                if("list_reply" !== $interactiveType) {
                $whatsappTimestamp = $ts->toDateTimeString();
                $m = Message::updateOrCreate(
                    ['wamid' => $wamid],
                    [
                        // set a ULID only on create — updateOrCreate will ignore this if row exists
                        'id'              => (string) Str::ulid(),
                        'conversation_id' => $conv->id,
                        'direction'       => 'in',
                        'type'            => $type,
                        'body'            => $bodyText,//$type === 'text' ? data_get($msg, 'text.body') : null,
                        'metadata'        => $extractedMetaData,//$this->extractMetadata($type, $msg),
                        'send_status'     => 'delivered',
                        'delivered_at'    => $ts,
                        'whatsapp_timestamp' => $whatsappTimestamp,
                    ]
                );
                if ($type === 'text' && is_string($bodyText) && preg_match('/\[LOGISTI:([0-9A-HJKMNP-TV-Z]{26}\.[a-f0-9]{16})\]/', $bodyText, $postReference)) {
                    $reference = $postReference[1];
                    $contactPhone = (string) ($contact->phone_e164 ?: $contact->wa_id);
                    DB::afterCommit(fn () => \App\Jobs\AttributeLogistiSocialMessage::dispatch((int) $tenantId, (int) $conv->id, $contactPhone, $reference)->onQueue('default'));
                }
                }

                // Start each new or reopened conversation by asking the customer for a language.
                $choice = $type === 'interactive' ? (string) (data_get($msg, 'interactive.list_reply.id') ?: data_get($msg, 'interactive.button_reply.id')) : '';
                if ($conv->wasRecentlyCreated || $isResolved) {
                    DB::table('whatsapp_intake_workflow_states')->where('tenant_id', $tenantId)->where('conversation_id', $conv->id)->delete();
                    $conv->assigned_to = null;
                    $conv->department_id = null;
                    $conv->conversation_language = null;
                    $conv->awaiting_language = true;
                    $conv->awaiting_dept = 0;
                    $conv->logisti_ai_handoff_at = null;
                    $conv->save();
                }
                $rentalSettings = \App\Services\MaestroSupportSettings::forTenant((int)$tenantId);
                if (!$rentalSettings['enabled'] && !$conv->department_id) { $conv->awaiting_language=false; $conv->awaiting_dept=0; $conv->save(); $conv->refreshWindowFromInbound($ts); return; }
                if ($conv->awaiting_language) {
                    $typed = mb_strtolower(trim((string) $bodyText));
                    if ($type === 'text' && in_array($typed, ['english', 'en', '1'], true)) $choice='language:en';
                    if ($type === 'text' && in_array($typed, ['العربية', 'عربي', 'ar', '2'], true)) $choice='language:ar';
                    if (in_array($choice, ['language:en', 'language:ar'], true)) {
                        $conv->conversation_language = substr($choice, -2);
                        $conv->awaiting_language = false;
                        $conv->awaiting_dept = 1;
                        $conv->save();
                        $contact->locale = $conv->conversation_language;
                        $contact->language = $conv->conversation_language;
                        $contact->save();
                        $conv->refreshWindowFromInbound($ts);
                        app(WaSendController::class)->interactiveListAuto(new Request(['conversation_id' => $conv->id]));
                    } else {
                        $conv->refreshWindowFromInbound($ts);
                        app(WhatsAppService::class)->sendInteractiveList(
                            toE164: (string) $from,
                            sections: [['title' => 'Language / اللغة', 'rows' => [
                                ['id' => 'language:en', 'title' => 'English'],
                                ['id' => 'language:ar', 'title' => 'العربية'],
                            ]]],
                            bodyText: $rentalSettings['language_prompt'],
                            buttonText: 'Language / اللغة'
                        );
                    }
                    if (in_array($type, ['image', 'video', 'audio', 'document', 'sticker'], true) && isset($m)) {
                        DB::afterCommit(fn () => DownloadWaMedia::dispatch($m->id, data_get($msg, "$type.id"), $type, data_get($msg, 'document.filename'))->onQueue('high'));
                    }
                    return;
                }

                // Phase-1 personal-number bridge forward:
                // Forward inbound customer text/media to assigned personal-number agent only
                // when membership + schedule checks pass.
                if (in_array($type, ['text', 'image', 'video', 'audio', 'document', 'sticker'], true)) {
                    $fromLooksLikeAgentPersonal = $this->isAgentPersonalNumberSender(
                        (string) $from,
                        (int) ($conv->tenant_id ?? $tenantId ?? 0)
                    );

                    if (!$fromLooksLikeAgentPersonal) {
                        $this->forwardInboundToAssignedPersonalAgent(
                            $conv,
                            $contact,
                            (string) $type,
                            (array) $msg,
                            is_string($bodyText) ? $bodyText : null
                        );
                    }
                }





                /* handle if waiting for interactive list */


                // ---- guard: if we’re awaiting department choice, only accept interactive replies ----
                $awaiting   = (int) ($conv->awaiting_dept ?? 0) > 0;
                $lastMenuAt = $conv->last_menu_sent_at;   // cast to datetime in model

            
				// $olderThan24h = !$conv->last_message_at || now()->diffInHours($conv->last_message_at) >= 24;
				// if ($olderThan24h && !$awaiting) {
				// app(\App\Http\Controllers\WaSendController::class)->interactiveListAuto(new \Illuminate\Http\Request(['conversation_id' => $conv->id]));
				// // flag is set by the controller after sending
				// return;
				// }


                // allow customer to explicitly request a human.
                $freeText = $type === 'text' ? trim((string) data_get($msg, 'text.body', '')) : '';
                $wantsHumanByKeyword = $freeText && preg_match('/\b(agent|human|support|representative)\b|موظف|موظفة|ممثّل|ممثل|خدمة العملاء|الدعم البشري/ui', $freeText);
                $wantsHumanByAffirmation = $this->isAffirmativeToRecentAiHandoff($conv, $freeText);
                $wantsHumanAgent = $wantsHumanByKeyword || $wantsHumanByAffirmation;
            	$menuFresh = $isResolved || !$conv->last_menu_sent_at || now()->diffInSeconds($conv->last_menu_sent_at) > 6;

                // While awaiting department selection, any free-text should bring menu back
                // (legacy behavior before AI path).
                if ($awaiting && $type === 'text') {
                    if ($wantsHumanAgent) {
                        $conv->logisti_ai_handoff_at = now();
                        $conv->save();
                    }
                    if ($menuFresh) {
                        $conv->last_menu_sent_at = now();
                        $conv->awaiting_dept = 1;
                        $conv->save();

                        app(\App\Http\Controllers\WaSendController::class)
                            ->interactiveListAuto(new \Illuminate\Http\Request(['conversation_id' => $conv->id]));
                    }

                    ++$processedMessageCount;
                    return;
                }

                // Trigger interactive menu for stale conversations too (>= 24h since previous activity)
                $olderThan24h = false;
                try {
                    $olderThan24h = (
                        (!$previousLastMessageAt || Carbon::parse($previousLastMessageAt)->lt(now()->subHours(24))) ||
                        (!$previousCustomerMessageAt || Carbon::parse($previousCustomerMessageAt)->lt(now()->subHours(24)))
                    );
                } catch (\Throwable $e) {
                    $olderThan24h = false;
                }
                $staleOrResolvedSession = $olderThan24h || $isResolved;
                $tenantIdForAi = (int) ($conv->tenant_id ?? $contact->tenant_id ?? 0);
                $aiEnabledForTenant = $this->isAiAutoReplyEnabledForTenant($tenantIdForAi);
                Log::info("human-request flow: awaiting {$awaiting}, resolved {$isResolved}, olderThan24h {$olderThan24h}, staleOrResolvedSession {$staleOrResolvedSession}, menuFresh: {$menuFresh}, wantsHumanAgent: {$wantsHumanAgent}, Type: {$type}, awaiting_val: {$conv->awaiting_dept}, processedMessageCount: {$processedMessageCount}");

                // Legacy fallback: if AI is disabled and customer returns after 24h, show interactive
                // department menu immediately, then auto-assign via existing AssignIfNoDept flow.
                if ($type === 'text' && !$wantsHumanAgent && $staleOrResolvedSession && $menuFresh) {
                    if (!$aiEnabledForTenant) {
                        $conv->assigned_to = null;
                        $conv->last_menu_sent_at = now();
                        $conv->awaiting_dept = 1;
                        $conv->save();

                        app(\App\Http\Controllers\WaSendController::class)
                            ->interactiveListAuto(new \Illuminate\Http\Request(['conversation_id' => $conv->id]));

                        AssignIfNoDept::dispatch($conv->id)->delay(now()->addSeconds(60));
                        ++$processedMessageCount;
                        return;
                    }
                }

                if ($type === 'text' && $wantsHumanAgent) {
                    $conv->logisti_ai_handoff_at = now();
                    $conv->save();
                    // If customer confirms AI handoff offer (yes/ok/sure), go straight to interactive menu.
                    if ($wantsHumanByAffirmation && $menuFresh && ! $conv->department_id) {
                        $conv->assigned_to = null;
                        $conv->last_menu_sent_at = now();
                        $conv->awaiting_dept = 1;
                        $conv->save();

                        app(\App\Http\Controllers\WaSendController::class)
                            ->interactiveListAuto(new \Illuminate\Http\Request(['conversation_id' => $conv->id]));

                        AssignIfNoDept::dispatch($conv->id)->delay(now()->addSeconds(60));
                        ++$processedMessageCount;
                        return;
                    }

                    if ($staleOrResolvedSession && $menuFresh && ! $conv->department_id) {
                        $conv->assigned_to = null;
                        $conv->last_menu_sent_at = now();
                        $conv->awaiting_dept = 1;
                        $conv->save();

                        app(\App\Http\Controllers\WaSendController::class)
                            ->interactiveListAuto(new \Illuminate\Http\Request(['conversation_id' => $conv->id]));

                        AssignIfNoDept::dispatch($conv->id)->delay(now()->addSeconds(60));
                        ++$processedMessageCount;
                        return;
                    }

                    $assignService = app(AssignmentService::class);
                    $lastAgentId = $conv->conversation_language === 'ar' ? app(RouterService::class)->pickNextAgentForConversation((int) $conv->department_id, (int) $conv->id)?->id : $this->resolveLastAgentIdForConversation($conv);
                    if (! $lastAgentId && $conv->conversation_language !== 'ar') {
                        $lastAgentId = User::withoutGlobalScope('tenant')
                            ->where('tenant_id', $tenantIdForAi)->where('presence', 'online')
                            ->where('last_seen_at', '>=', now()->subMinutes(5))
                            ->where(function ($q) { $q->where('is_admin', 1)->orWhere('is_super_admin', 1); })
                            ->orderBy('id')->value('id');
                    }
                    if ($lastAgentId) {
                        $assignedAgent = $assignService->assign(
                            $conv,
                            $lastAgentId,
                            'customer_requested_agent_reconnect',
                            $conv->department_id ? (int) $conv->department_id : null
                        );

                        if ($assignedAgent) {
                            $conv->awaiting_dept = 0;
                            $conv->last_menu_sent_at = null;
                            $conv->save();
                            app(WhatsAppService::class)->sendText($from, $conv->conversation_language === 'ar' ? "تم تحويل طلبك إلى فريق الدعم وسيرد عليك موظف هنا." : "Your request has been assigned to our support team. A person will reply here.");
                            ++$processedMessageCount;
                            return;
                        }
                    }

                    // Keep the request visible and unassigned instead of promising a person who is offline.
                    $conv->assigned_to = null;
                    $conv->awaiting_dept = 0;
                    $conv->status = 'awaiting';
                    $conv->save();
                    app(WhatsAppService::class)->sendText($from, $conv->conversation_language === 'ar' ? 'لا يوجد موظف متاح حالياً. طلبك في قائمة الانتظار لفريقنا.' : 'No support agent is available right now. Your request is queued for our team.');
                    ++$processedMessageCount;
                    return;

                }

                ++$processedMessageCount;
                Log::warning('WA after sending interactive response.');

                // AI auto-reply (tenant-feature-gated) for free-text inbound only.
                // Kept async to avoid slowing webhook transaction.
                $aiQueuedForMessage = false;
                $departmentAgent = $conv->department_id ? Department::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->whereKey($conv->department_id)->value('logisti_ai_agent_id') : null;
                if ($type === 'text' && !empty($bodyText) && !$wantsHumanAgent && $departmentAgent && ! $conv->logisti_ai_handoff_at) {
                    $aiQueuedForMessage = true;
                    DB::afterCommit(function () use ($conv, $contact, $bodyText, $departmentAgent) {
                        HandleLogistiDepartmentAiReply::dispatch((int) $conv->id, (int) $contact->id, (int) $departmentAgent, (string) $bodyText)->onQueue('logisti_department_ai');
                    });
                } elseif (! $departmentAgent && $type === 'text' && !empty($bodyText) && !$wantsHumanAgent && $aiEnabledForTenant) {
                    // AI-until-human mode: keep AI active on inbound text for enabled tenants.
                    $conv->awaiting_dept = 0;
                    $conv->last_menu_sent_at = null;
                    $conv->save();
                    $aiQueuedForMessage = true;

                    DB::afterCommit(function () use ($conv, $contact, $bodyText) {
                        HandleInboundAiBotReply::dispatch(
                            (int) $conv->id,
                            (int) $contact->id,
                            (string) $bodyText
                        )->onQueue('high');
                    });
                }

                /* end of handle if waiting for interactive list */


                // $olderThan24h = !$conv->last_message_at || now()->diffInHours($conv->last_message_at) >= 24;
                // if ($olderThan24h && !$awaiting) {
                // 	app(\App\Http\Controllers\WaSendController::class)->interactiveListAuto(new \Illuminate\Http\Request(['conversation_id' => $conv->id]));
                // 	// flag is set by the controller after sending
                // Log::info("should send interactive");
                // 	return;
                // }






                //if($type !== 'interactive'){
                //}
                // interactive routing (buttons / lists)
                // if ($type === 'interactive') {
                //     $meta    = $this->extractMetadata($type, $msg);
                //     $replyId = data_get($meta, 'interactive.id');
                //     Log::warning('WA interactive reply id:' . $replyId);
                //     if ($replyId) {
                //         $conv->update([
                //             'department_id' => $replyId
                //         ]);
                //         // $router = app(\App\Services\RouterService::class);
                //         // if ($deptId = $router->departmentIdFor($replyId)) {
                //         //     $router->autoAssignToDept($conv->id, $deptId);
                //         // }
                //     }
                // }




















                // --- universal routing & assignment (all message types) ---
                $deptId = $conv->department_id ?? null;

                // if it's interactive, try mapping reply.id -> department via routing_rules
                /*if ($type === 'interactive') {
                    $meta    = $this->extractMetadata($type, $msg);
                    $replyId = data_get($meta, 'interactive.id');
                    if ($replyId) {
                        $deptId = app(\App\Services\RouterService::class)->departmentIdFor($replyId);
                    }
                }*/




                if ($type === 'interactive') {
                    $wa      = app(WhatsAppService::class);
                    $router  = app(RouterService::class);
                    $assign  = app(AssignmentService::class);
                    Log::info("In interactive block");

                    // log inbound selection (optional, nice for timeline)
                    // Message::create([
                    //     'id'              => (string) Str::ulid(),
                    //     'conversation_id' => $conv->id,
                    //     'direction'       => 'in',
                    //     'type'            => 'interactive',
                    //     'body'            => 'Interactive reply',
                    //     'send_status'     => 'delivered',
                    //     'metadata'        => ['raw' => $msg['interactive'] ?? []],
                    //     'wamid'           => $msg['id'] ?? null,
                    //     'received_at'     => now(),
                    // ]);

                    $interactive = $msg['interactive'] ?? [];
                    $itType      = $interactive['type'] ?? null;

                    // normalize reply payload for list or button replies
                    $reply = null;
                    if ($itType === 'list_reply') {
                        $reply = $interactive['list_reply'] ?? null;     // {id,title,description?}
                    } elseif ($itType === 'button_reply') {
                        $reply = $interactive['button_reply'] ?? null;   // {id,title}
                    }

                    // nothing useful? stop
                    if (!$reply || empty($reply['id'])) {
                        return response('ok');
                    }

                    $choiceId = (string) $reply['id'];

                    if (str_starts_with($choiceId, 'account:')) {
                        $currentDept = $conv->department_id ? Department::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->find($conv->department_id) : null;
                        if (! $currentDept || ! in_array($currentDept->slug, ['customer-success', 'inquiry', 'bookings-payments'], true) || $conv->logisti_ai_handoff_at || $conv->awaiting_dept) return response('ok');
                        if ($choiceId === 'account:agent') {
                            $conv->logisti_ai_handoff_at = now();
                            $conv->status = 'awaiting';
                            $conv->save();
                            $agent = app(RouterService::class)->pickNextAgentForConversation((int) $conv->department_id, (int) $conv->id);
                            $assigned = $agent ? app(AssignmentService::class)->assign($conv, $agent->id, 'customer_requested_agent', (int) $conv->department_id) : null;
                            $wa->sendText($from, $assigned ? ($conv->conversation_language === 'ar' ? 'تم تحويل طلبك إلى فريق الدعم وسيرد عليك موظف هنا.' : 'Your request has been assigned to our support team. A person will reply here.') : ($conv->conversation_language === 'ar' ? 'لا يوجد موظف متاح حالياً. طلبك في قائمة الانتظار.' : 'No support agent is available right now. Your request is queued for our team.'));
                            $conv->refreshWindowFromInbound($ts);
                            return response('ok');
                        }
                        if ($choiceId === 'account:departments') {
                            $conv->awaiting_dept = 1;
                            $conv->department_id = null;
                            $conv->save();
                            app(WaSendController::class)->interactiveListAuto(new Request(['conversation_id' => $conv->id]));
                        } else {
                            app(\App\Services\Logisti\CustomerAccountMenu::class)->handle($conv, $contact, (string) $from, $choiceId);
                        }
                        $conv->refreshWindowFromInbound($ts);
                        return response('ok');
                    }

                    // ---- demo self-service flows (tenant-specific) ----
                    $tenantIdForDemo = (int) ($conv->tenant_id ?? $this->tenantContext->tenantId() ?? 0);
                    $normalizedFrom = preg_replace('/\D+/', '', (string) $from);

                    if ($choiceId === 'demo:vehicles') {
                        $vehicles = DemoVehicle::query()
                            ->where('tenant_id', $tenantIdForDemo)
                            ->where('phone_e164', $normalizedFrom)
                            ->orderByDesc('last_signal_at')
                            ->limit(10)
                            ->get();

                        if ($vehicles->isEmpty()) {
                            $wa->sendText($from, "No vehicles found for your mobile number. Please contact fleet support.");
                            return response('ok');
                        }

                        $rows = $vehicles->map(function ($v) {
                            return [
                                'id' => "vehicle:{$v->id}",
                                'title' => substr((string) $v->plate_number, 0, 24),
                                'description' => substr(((int) $v->speed_kmh) . " km/h • " . (string) ($v->location_text ?? 'Unknown location'), 0, 72),
                            ];
                        })->values()->all();

                        $wa->sendInteractiveList(
                            toE164: $from,
                            sections: [[
                                'title' => 'Your Vehicles',
                                'rows' => $rows,
                            ]],
                            bodyText: "Select a vehicle to view live details.",
                            buttonText: 'View vehicles',
                            header: ['type' => 'text', 'text' => 'DigiTrack Vehicle Info'],
                            footer: ['text' => 'Live demo data']
                        );
                        // Keep conversation in "awaiting department" mode for next free-text message.
                        $conv->awaiting_dept = 1;
                        $conv->last_menu_sent_at = null;
                        $conv->save();
                        return response('ok');
                    }

                    if (str_starts_with($choiceId, 'vehicle:')) {
                        $vehicleId = (int) substr($choiceId, 8);
                        $vehicle = DemoVehicle::query()
                            ->where('tenant_id', $tenantIdForDemo)
                            ->where('phone_e164', $normalizedFrom)
                            ->where('id', $vehicleId)
                            ->first();

                        if (!$vehicle) {
                            $wa->sendText($from, "Vehicle not found for this number.");
                            return response('ok');
                        }

                        $lastSignal = $vehicle->last_signal_at
                            ? Carbon::parse($vehicle->last_signal_at)->timezone('Asia/Dubai')->format('d M Y, h:i A')
                            : 'N/A';
                        $details = "Vehicle: {$vehicle->plate_number}\n"
                            . "Speed: {$vehicle->speed_kmh} km/h\n"
                            . "Status: " . ucfirst((string) $vehicle->status) . "\n"
                            . "Location: " . ($vehicle->location_text ?: 'N/A') . "\n"
                            . "Last Signal: {$lastSignal}";
                        $wa->sendText($from, $details);
                        // Keep conversation in "awaiting department" mode for next free-text message.
                        $conv->awaiting_dept = 1;
                        $conv->last_menu_sent_at = null;
                        $conv->save();
                        return response('ok');
                    }

                    if ($choiceId === 'demo:shipments') {
                        $shipments = DemoShipment::query()
                            ->where('tenant_id', $tenantIdForDemo)
                            ->where('phone_e164', $normalizedFrom)
                            ->orderByDesc('last_update_at')
                            ->limit(10)
                            ->get();

                        if ($shipments->isEmpty()) {
                            $wa->sendText($from, "No shipments found for your mobile number. Please contact support.");
                            return response('ok');
                        }

                        $rows = $shipments->map(function ($s) {
                            return [
                                'id' => "shipment:{$s->id}",
                                'title' => substr((string) $s->tracking_no, 0, 24),
                                'description' => substr((string) $s->status . " • " . (int) $s->progress_percent . "%", 0, 72),
                            ];
                        })->values()->all();

                        $wa->sendInteractiveList(
                            toE164: $from,
                            sections: [[
                                'title' => 'Your Shipments',
                                'rows' => $rows,
                            ]],
                            bodyText: "Select a shipment to see tracking details.",
                            buttonText: 'Track shipments',
                            header: ['type' => 'text', 'text' => 'Fast Logistics Tracking'],
                            footer: ['text' => 'Live demo data']
                        );
                        // Keep conversation in "awaiting department" mode for next free-text message.
                        $conv->awaiting_dept = 1;
                        $conv->last_menu_sent_at = null;
                        $conv->save();
                        return response('ok');
                    }

                    if (str_starts_with($choiceId, 'shipment:')) {
                        $shipmentId = (int) substr($choiceId, 9);
                        $shipment = DemoShipment::query()
                            ->where('tenant_id', $tenantIdForDemo)
                            ->where('phone_e164', $normalizedFrom)
                            ->where('id', $shipmentId)
                            ->first();

                        if (!$shipment) {
                            $wa->sendText($from, "Shipment not found for this number.");
                            return response('ok');
                        }

                        $lastUpdate = $shipment->last_update_at
                            ? Carbon::parse($shipment->last_update_at)->timezone('Asia/Dubai')->format('d M Y, h:i A')
                            : 'N/A';
                        $eta = $shipment->eta_at
                            ? Carbon::parse($shipment->eta_at)->timezone('Asia/Dubai')->format('d M Y, h:i A')
                            : 'N/A';

                        $details = "Tracking: {$shipment->tracking_no}\n"
                            . "Status: {$shipment->status}\n"
                            . "Progress: {$shipment->progress_percent}%\n"
                            . "Last Location: " . ($shipment->last_location ?: 'N/A') . "\n"
                            . "Last Update: {$lastUpdate}\n"
                            . "ETA: {$eta}";
                        $wa->sendText($from, $details);
                        // Keep conversation in "awaiting department" mode for next free-text message.
                        $conv->awaiting_dept = 1;
                        $conv->last_menu_sent_at = null;
                        $conv->save();
                        return response('ok');
                    }

                    // --- derive department id from the row/button id you sent (e.g., "dept:5") ---
                    $deptId = null;
                    if (str_starts_with($choiceId, 'dept:')) {
                        $deptId = (int) substr($choiceId, 5);
                    } elseif (ctype_digit($choiceId)) {
                        $deptId = (int) $choiceId;
                    }

                    // Thishan - 2025/11/26 - Special handling for "Track My Order" department (id=9)
                    // Track My Order department selected. Assign to same department
                    if(self::TRACK_MY_ORDER_DEPT_ID == $deptId && $isResolved && $conv->resolved_from_dept_id) {
                        Message::create([
                            // set a ULID only on create — updateOrCreate will ignore this if row exists
                            'id'              => (string) Str::ulid(),
                            'conversation_id' => $conv->id,
                            'direction'       => 'out',
                            'type'            => 'transfer',
                            'body'            => "",//$type === 'text' ? data_get($msg, 'text.body') : null,
                            'metadata'        => [
                                "from_agent_id" => 0,
                                "from_dept_id" => $conv->resolved_from_dept_id,
                                "to_dept_id" => $conv->department_id,
                                "reason" => "Track My Order - Dept Selected"
                            ],//$this->extractMetadata($type, $msg),
                            'send_status'     => 'delivered',
                            'delivered_at'    => $ts,
                        ]);
                        $deptId = $conv->resolved_from_dept_id;
                    }

                    $dept = $deptId ? Department::find($deptId) : null;
                    if (!$dept || !$dept->is_active || (int)$dept->tenant_id !== (int)$tenantId) {
                        $wa->sendText($from, "Sorry, that option isn’t available. Please choose again:");
                        // re-send the auto-built menu
                        app(WaSendController::class)->interactiveListAuto(new Request(['conversation_id' => $conv->id]));
                        return response('ok');
                    }

                    // --- check department working hours (if helper exists) ---
                    if (method_exists($dept, 'isOpenAt') && !$dept->isOpenAt()) {
                        $settings=\App\Services\MaestroSupportSettings::forTenant((int)$tenantId);
                        $wa->sendText($from, $conv->conversation_language === 'ar' ? $settings['closed_ar'] : $settings['closed_en']);
                        app(WaSendController::class)->interactiveListAuto(new Request(['conversation_id' => $conv->id]));
                        return response('ok');
                    }

                    // Check if selected department id a dummy department, if so, assign to default department
                    if($dept->is_dummy) {
                        $defaultDept = Department::where('is_dummy',0)->where('is_active',1)->where('is_default', 1)->first();
                        if($defaultDept) {

                            $m = Message::create([
                                // set a ULID only on create — updateOrCreate will ignore this if row exists
                                'id'              => (string) Str::ulid(),
                                'conversation_id' => $conv->id,
                                'direction'       => 'out',
                                'type'            => 'transfer',
                                'body'            => "",//$type === 'text' ? data_get($msg, 'text.body') : null,
                                'metadata'        => [
                                    "from_agent_id" => 0,
                                    "from_dept_id" => $dept->id,
                                    "to_dept_id" => $defaultDept->id,
                                    "reason" => "Dummy Department"
                                ],//$this->extractMetadata($type, $msg),
                                'send_status'     => 'delivered',
                                'delivered_at'    => $ts,
                            ]);
                        
                            $dept = $defaultDept;
                            $deptId = $defaultDept->id;
                        }
                    }

                    if (in_array($dept->slug, ['customer-success', 'inquiry', 'bookings-payments'], true) && ! $conv->logisti_ai_handoff_at) {
                        $conv->department_id = $dept->id;
                        $conv->assigned_to = null;
                        $conv->awaiting_dept = 0;
                        $conv->status = 'open';
                        $conv->save();
                        app(\App\Services\Logisti\CustomerAccountMenu::class)->menu($conv, (string) $from);
                        $conv->refreshWindowFromInbound($ts);
                        return response('ok');
                    }

                    if ($dept->logisti_ai_agent_id && ! $conv->logisti_ai_handoff_at) {
                        $conv->department_id = $dept->id;
                        $conv->assigned_to = null;
                        $conv->awaiting_dept = 0;
                        $conv->status = 'open';
                        $conv->logisti_ai_handoff_at = null;
                        $conv->save();
                        $wa->sendText($from, $conv->conversation_language === 'ar' ? "تم الاتصال بالقسم. يمكن للمساعد الذكي مساعدتك؛ اكتب موظف للتحدث إلى شخص." : "Connected to {$dept->name}. Our AI assistant can help; type agent whenever you want a person.");
                        $firstText = Message::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->where('conversation_id', $conv->id)->where('direction', 'in')->where('type', 'text')->whereNotNull('body')->latest('created_at')->value('body');
                        if ($firstText) {
                            DB::afterCommit(fn () => HandleLogistiDepartmentAiReply::dispatch((int) $conv->id, (int) $contact->id, (int) $dept->logisti_ai_agent_id, (string) $firstText)->onQueue('logisti_department_ai'));
                        }
                        return response('ok');
                    }

                    // --- pick an eligible agent (router may return stdClass or User) ---
                    $candidate = $router->pickNextAgentForConversation($dept->id, $conv->id, []);
                    $agent = $candidate instanceof User ? $candidate : ($candidate?->id ? User::find($candidate->id) : null);

                    if (!$agent) {
                        $conv->department_id = $dept->id;
                        $conv->assigned_to = null;
                        $conv->awaiting_dept = 0;
                        $conv->status = 'awaiting';
                        $conv->logisti_ai_handoff_at = now();
                        $conv->save();
                        $wa->sendText($from, $conv->conversation_language === 'ar' ? 'لا يوجد موظف متاح حالياً. تم تسجيل طلبك وسيقوم فريقنا بالرد عليك.' : 'No support agent is available right now. Your request is queued for our team.');
                        return response('ok');
                    }

                    // --- commit the assignment to the chosen department/agent ---
                    $assigned = $assign->assignTo($conv, $agent, 'dept_selected', $dept->id);

                    if ($assigned) {
                    	$conv->awaiting_dept = 0;
                        $conv->logisti_ai_handoff_at = now();
                    	$conv->save();
                    	app(\App\Services\AssignmentOrchestrator::class)->initialAutoAssignByIds($conv->id, $dept->id);
                        $wa->sendText($from, $conv->conversation_language === 'ar' ? 'تم تحويلك إلى '.($dept->name_ar ?: $dept->name).'، وسيرد عليك أحد موظفينا قريباً.' : "Connected to {$dept->name}. An agent will reply shortly.");
                        $wa->sendText($from, $conv->conversation_language === 'ar' ? 'مرحباً، أنا '.$agent->name.' وسأساعدك اليوم.' : 'Hello, my name is '.$agent->name.', I’ll be assisting you today.');
                    } else {
                        // capacity race lost or commit failed quietly
                        $wa->sendText($from, "We’re connecting you shortly.");
                    }

                    return response('ok');
                }














                if("location" === $type) {
                    $wa      = app(WhatsAppService::class);
                    $router  = app(RouterService::class);
                    $assign  = app(AssignmentService::class);
                    $locationMeta = $this->extractMetadata($type, $msg);
                    $whatsappTimestamp = $ts->toDateTimeString();


                    $bodyText = "";//Location received: Lat " . ($locationMeta['location']['lat'] ?? "N/A") . ", Lng " . ($locationMeta['location']['lng'] ?? "N/A");
                    $m = Message::updateOrCreate(
                        ['wamid' => $wamid],
                        [
                            // set a ULID only on create — updateOrCreate will ignore this if row exists
                            'id'              => (string) Str::ulid(),
                            'conversation_id' => $conv->id,
                            'direction'       => 'in',
                            'type'            => $type,
                            'body'            => $bodyText,//$type === 'text' ? data_get($msg, 'text.body') : null,
                            'metadata'        => $locationMeta,//$this->extractMetadata($type, $msg),
                            'send_status'     => 'delivered',
                            'delivered_at'    => $ts,
                            'whatsapp_timestamp' => $whatsappTimestamp,
                        ]
                    );
                    $locationDepartment = $conv->department_id ? Department::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->whereKey($conv->department_id)->first() : null;
                    if ($locationDepartment && $locationDepartment->slug === 'sales' && $locationDepartment->logisti_ai_agent_id && ! $conv->logisti_ai_handoff_at && ! $conv->awaiting_dept) {
                        DB::afterCommit(fn () => HandleLogistiDepartmentAiReply::dispatch((int) $conv->id, (int) $contact->id, (int) $locationDepartment->logisti_ai_agent_id, 'The customer shared a WhatsApp location.')->onQueue('logisti_department_ai'));
                    }
                }




























                // fallback to Department 1 if none resolved
                if (! $deptId) {
                    //$deptId = 1;
                }


                // set department if missing
                if (is_null($conv->department_id) && !$aiQueuedForMessage) {
                    $conv->department_id = $deptId;
                    $conv->awaiting_dept = 1;
                    $conv->save();
                }

                // IMPORTANT: do the actual assignment *after* this outer transaction commits
                $convIdForAssign = $conv->id;
                $deptIdForAssign = $deptId ?? $conv->department_id;
                \DB::afterCommit(function () use ($convIdForAssign, $deptIdForAssign, $aiQueuedForMessage) {
                    if (!$deptIdForAssign || $aiQueuedForMessage) {
                        return;
                    }
                    // assign to an online agent in the chosen department (your RouterService picks first-online)
                    //app(\App\Services\RouterService::class)->autoAssignToDept($convIdForAssign, $deptIdForAssign);
                    app(\App\Services\AssignmentOrchestrator::class)->initialAutoAssignByIds($convIdForAssign, $deptIdForAssign);
                });






                // media download
                if (in_array($type, ['image', 'video', 'audio', 'document', 'sticker'], true)) {
                    $mediaId  = data_get($msg, "$type.id");
                    $filename = data_get($msg, 'document.filename');
                    Log::info("Dispatching media download job for media ID: {$mediaId}");
                    $messageIdForMedia = $m->id;
                    \DB::afterCommit(function () use ($messageIdForMedia, $mediaId, $type, $filename) {
                        DownloadWaMedia::dispatch($messageIdForMedia, $mediaId, $type, $filename)->onQueue('high');
                    });
                }

                // refresh session/unread counters
                $conv->refreshWindowFromInbound($ts);
            });

            // ---- AFTER COMMIT: try auto-assign to an agent ----
            // if ($conv->id) {
            // if ($conv = Conversation::find($conv->id)) {
            // // Will only assign if it's unassigned/awaiting and agent has capacity
            // $this->assign->autoAssignIfNeeded($conv);
            // }
            // }
        }

        /* =========================
         * outbound statuses
         * ========================= */
        foreach ((array) data_get($value, 'statuses', []) as $st) {
            $wamid  = data_get($st, 'id');
            $status = data_get($st, 'status'); // sent|delivered|read|failed
            $ts     = Carbon::createFromTimestampUTC((int) data_get($st, 'timestamp'))->timezone('Asia/Dubai');

            $acceptedStatus = $this->webhookIngestService->claimEvent(
                provider: 'whatsapp',
                tenantId: $tenantId,
                messageId: ($wamid ? "{$wamid}:{$status}" : null),
                payload: [
                    'kind' => 'status',
                    'status' => $st,
                ]
            );
            if (!$acceptedStatus) {
                continue;
            }

        if ($msg = Message::where('wamid', $wamid)->first()) {
                match ($status) {
                    'sent'      => $msg->update([
                        'send_status' => 'sent', 
                        'sent_at' => $ts,
                        // Always capture WhatsApp's timestamp from webhook, overwrite if null
                        'whatsapp_timestamp' => $msg->whatsapp_timestamp ?? $ts
                    ]),
                    'delivered' => $msg->update([
                        'send_status' => 'delivered', 
                        'delivered_at' => $ts,
                        // Capture timestamp on delivered status if not already set
                        'whatsapp_timestamp' => $msg->whatsapp_timestamp ?? $ts
                    ]),
                    'read'      => $msg->update([
                        'send_status' => 'read', 
                        'read_at' => $ts,
                        // Capture timestamp on read status if not already set
                        'whatsapp_timestamp' => $msg->whatsapp_timestamp ?? $ts
                    ]),
                    'failed'    => $msg->update([
                        'send_status'   => 'failed',
                        'error_code'    => data_get($st, 'errors.0.code'),
                        'error_message' => data_get($st, 'errors.0.title'),
                    ]),
                    default     => null,
                };
            }
        }

        return response()->json(['ok' => true]);
    }

    /** pull useful bits into `metadata` column */
    private function extractMetadata(string $type, array $msg): array
    {
        if ($type === 'interactive') {
            $i = data_get($msg, 'interactive');
            if (data_get($i, 'type') === 'button_reply') {
                return ['interactive' => [
                    'type'  => 'button_reply',
                    'id'    => data_get($i, 'button_reply.id'),
                    'title' => data_get($i, 'button_reply.title'),
                ]];
            }
            if (data_get($i, 'type') === 'list_reply') {
                return ['interactive' => [
                    'type'  => 'list_reply',
                    'id'    => data_get($i, 'list_reply.id'),
                    'title' => data_get($i, 'list_reply.title'),
                ]];
            }
            if (data_get($i, 'type') === 'nfm_reply') {
                return ['interactive' => [
                    'type'  => 'nfm_reply',
                    'response_json'    => data_get($i, 'nfm_reply.response_json'),
                    'body' => data_get($i, 'nfm_reply.body'),
                    'name' => data_get($i, 'nfm_reply.name'),
                ]];
            }
        }

        if (in_array($type, ['image', 'video', 'audio', 'document', 'sticker'], true)) {
            return ['media' => [
                'id'       => data_get($msg, "$type.id"),
                'mime'     => data_get($msg, "$type.mime_type"),
                'sha256'   => data_get($msg, "$type.sha256"),
                'filename' => data_get($msg, 'document.filename'),
            	'caption'  => data_get($msg, "$type.caption"),
            ]];
        }

        if ($type === 'location') {
            return ['location' => [
                'lat'  => data_get($msg, 'location.latitude'),
                'lng'  => data_get($msg, 'location.longitude'),
                'name' => data_get($msg, 'location.name'),
                'addr' => data_get($msg, 'location.address'),
            ]];
        }


        if($type === 'contacts') {
            // $cData = data_get($msg, 'contacts') ?? [];
        	$contacts = data_get($msg, 'contacts', []);
        	return ['contacts' => $this->normalizeResponse($contacts)];
        }

        $replyToId = (string) data_get($msg, 'context.id') ?? null;
        if ($replyToId) {
            return [
                'reply_to_wamid' => $replyToId
            ];
        }

        return [];
    }

    private function resolveLastAgentIdForConversation(Conversation $conversation): ?int
    {
        $tenantId = (int) ($conversation->tenant_id ?? 0);

        $candidateAgentIds = [];
        if (!empty($conversation->assigned_to)) {
            $candidateAgentIds[] = (int) $conversation->assigned_to;
        }

        $assignmentMessages = Message::query()
            ->withoutGlobalScope('tenant')
            ->where('conversation_id', (int) $conversation->id)
            ->whereIn('type', ['assignment', 'transfer'])
            ->orderByDesc('created_at')
            ->limit(30)
            ->get(['metadata']);

        foreach ($assignmentMessages as $message) {
            $metadata = is_array($message->metadata) ? $message->metadata : [];
            foreach (['assigned_to_id', 'to_agent_id', 'from_agent_id'] as $key) {
                $id = (int) ($metadata[$key] ?? 0);
                if ($id > 0) {
                    $candidateAgentIds[] = $id;
                }
            }
        }

        $candidateAgentIds = array_values(array_unique(array_filter($candidateAgentIds)));
        if (empty($candidateAgentIds)) {
            return null;
        }

        $agentQuery = User::query()->withoutGlobalScope('tenant')->whereIn('id', $candidateAgentIds);
        if ($tenantId > 0) {
            $agentQuery->where('tenant_id', $tenantId);
        }

        $agent = $agentQuery
            ->where('is_supervisor', 0)
            ->where('presence', 'online')
            ->where('last_seen_at', '>=', now()->subMinutes(5))
            ->orderByRaw('FIELD(id,' . implode(',', $candidateAgentIds) . ')')
            ->first();

        return $agent ? (int) $agent->id : null;
    }

    private function isAffirmativeToRecentAiHandoff(Conversation $conversation, string $text): bool
    {
        $normalized = strtolower(trim($text));
        if ($normalized === '') {
            return false;
        }

        if (!preg_match('/^(yes|yep|yeah|ok|okay|sure|please|connect|proceed|go ahead)$/i', $normalized)) {
            return false;
        }

        $recentHandoff = DB::connection('mysql')
            ->table('ai_runs')
            ->where('conversation_id', (int) $conversation->id)
            ->where('status', 'handoff')
            ->where('created_at', '>=', now()->subMinutes(20))
            ->exists();

        return (bool) $recentHandoff;
    }

    private function isAiAutoReplyEnabledForTenant(int $tenantId): bool
    {
        if ($tenantId <= 0) {
            return false;
        }

        $featureEnabled = app(FeatureGate::class)->isEnabled('AI_BOT_CHANNELS', $tenantId);
        if (!$featureEnabled) {
            return false;
        }

        $settings = AiSetting::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->first();

        return (bool) ($settings?->enabled ?? false);
    }

    private function handleInboundPersonalAgentMessage(string $from, int $tenantId, string $type, array $inboundMessage): bool
    {
        $text = '';
        if ($type === 'text') {
            $text = trim((string) data_get($inboundMessage, 'text.body', ''));
            if ($text === '') return false;
        } else {
            $text = trim((string) data_get($inboundMessage, "{$type}.caption", ''));
        }

        if ($tenantId <= 0) {
            return false;
        }

        if (!$this->isPersonalBridgeEnabledForTenant($tenantId)) {
            return false;
        }

        $candidateAgentIds = $this->resolvePersonalAgentIdsByPhone($from, $tenantId);
        if (empty($candidateAgentIds)) {
            return false;
        }

        $conversation = $this->resolveBridgeTargetConversation($candidateAgentIds, $tenantId, $text);
        if (!$conversation) {
            app(WhatsAppService::class)->sendText(
                $from,
                'Please reply with the conversation reference, for example #C-1234 followed by your message. The conversation must still be assigned to you and open.'
            );
            return true;
        }

        $agent = User::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('id', (int) $conversation->assigned_to)
            ->first();
        if (!$agent) {
            $agent = User::query()
                ->withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->whereIn('id', $candidateAgentIds)
                ->first();
        }

        $customer = Contact::query()
            ->withoutGlobalScope('tenant')
            ->where('id', (int) $conversation->contact_id)
            ->first();
        $to = (string) ($customer?->phone_e164 ?: $customer?->wa_id ?: '');
        if ($to === '') {
            return true;
        }

        $relayText = trim((string) preg_replace('/#C-\d+\s*/i', '', $text));
        if ($type === 'text' && $relayText === '') {
            app(WhatsAppService::class)->sendText($from, 'Please include your reply after the conversation reference.');
            return true;
        }

        DB::transaction(function () use ($conversation, $agent, $tenantId, $relayText, $type, $inboundMessage, $to) {
            if (in_array((string) $conversation->status, ['resolve', 'resolved', 'close', 'closed'], true)) {
                $conversation->status = 'open';
            }
            $conversation->assigned_to = (int) $agent->id;
            $conversation->last_agent_reply_at = now();
            $conversation->last_message_at = now();
            $conversation->save();

            $bridgeMeta = [
                'bridge' => [
                    'mode' => 'personal_number',
                    'direction' => 'agent_to_customer',
                    'agent_id' => (int) $agent->id,
                    'agent_phone' => (string) $agent->mobile_number,
                    'via' => 'personal_bridge',
                ],
            ];

            if ($type === 'text') {
                $outbound = Message::create([
                    'id' => (string) Str::ulid(),
                    'tenant_id' => $tenantId,
                    'conversation_id' => (int) $conversation->id,
                    'direction' => 'out',
                    'type' => 'text',
                    'body' => $relayText,
                    'send_status' => 'queued',
                    'metadata' => $bridgeMeta,
                ]);

                \App\Jobs\SendWaTextJob::dispatch($outbound->id);
                return;
            }

            $mediaId = (string) data_get($inboundMessage, "{$type}.id", '');
            if ($mediaId === '') {
                return;
            }

            $caption = trim((string) preg_replace('/#C-\d+\s*/i', '', (string) data_get($inboundMessage, "{$type}.caption", '')));
            $filename = (string) data_get($inboundMessage, 'document.filename', '');

            $resp = app(WhatsAppService::class)->sendMediaById(
                $to,
                $type,
                $mediaId,
                $caption !== '' ? $caption : null,
                $filename !== '' ? $filename : null
            );

            Message::create([
                'id' => (string) Str::ulid(),
                'tenant_id' => $tenantId,
                'conversation_id' => (int) $conversation->id,
                'direction' => 'out',
                'type' => $type,
                'body' => $caption !== '' ? $caption : null,
                'send_status' => 'sent',
                'wamid' => (string) data_get($resp, 'messages.0.id', ''),
                'metadata' => array_merge($bridgeMeta, [
                    'media' => [
                        'id' => $mediaId,
                        'filename' => $filename !== '' ? $filename : null,
                    ],
                ]),
            ]);
        });

        return true;
    }

    private function resolvePersonalAgentIdsByPhone(string $phone, int $tenantId): array
    {
        $plain = ltrim($phone, '+');
        $variants = array_values(array_unique([
            $phone,
            $plain,
            '+' . $plain,
        ]));

        return User::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('personal_number', 1)
            ->whereIn('mobile_number', $variants)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    private function resolveBridgeTargetConversation(array $candidateAgentIds, int $tenantId, string $text): ?Conversation
    {
        $tokenConversationId = 0;
        if (preg_match('/#C-(\d+)/i', $text, $matches)) {
            $tokenConversationId = (int) ($matches[1] ?? 0);
        }

        $query = Conversation::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->whereIn('assigned_to', $candidateAgentIds);

        if ($tokenConversationId <= 0) return null;
        return $query->where('id', $tokenConversationId)
            ->whereNotIn('status', ['resolve', 'resolved', 'close', 'closed'])->first();
    }

    private function forwardInboundToAssignedPersonalAgent(
        Conversation $conversation,
        Contact $contact,
        string $type,
        array $incomingMessage,
        ?string $customerMessage = null
    ): void {
        try {
            $tenantId = (int) ($conversation->tenant_id ?? 0);
            if ($tenantId <= 0) {
                return;
            }

            if (!$this->isPersonalBridgeEnabledForTenant($tenantId)) {
                return;
            }

            $agentId = (int) ($conversation->assigned_to ?? 0);
            if ($agentId <= 0) {
                return;
            }

            $agent = User::query()
                ->withoutGlobalScope('tenant')
                ->where('id', $agentId)
                ->where('tenant_id', $tenantId)
                ->first();

            if (!$agent || !(bool) $agent->personal_number || empty($agent->mobile_number)) {
                return;
            }

            if (!$this->isWithinPersonalBridgeWindow($agent, $tenantId)) {
                Log::info('Personal bridge skipped: outside configured window', [
                    'tenant_id' => $tenantId,
                    'conversation_id' => (int) $conversation->id,
                    'agent_id' => (int) $agent->id,
                ]);
                return;
            }

            $customerName = trim((string) ($contact->name ?? 'Customer'));
            $customerPhone = (string) ($contact->phone_e164 ?: $contact->wa_id ?: '');
            $agentPhone = (string) $agent->mobile_number;

            if ($type === 'text') {
                $messageText = "Customer update\n"
                    . "Ref: #C-{$conversation->id}\n"
                    . "Customer: {$customerName} ({$customerPhone})\n"
                    . "Message: " . (string) ($customerMessage ?? '') . "\n\nReply with #C-{$conversation->id} followed by your message.";

                app(WhatsAppService::class)->sendText($agentPhone, $messageText);
                return;
            }

            $mediaId = (string) data_get($incomingMessage, "{$type}.id", '');
            if ($mediaId === '') {
                return;
            }

            $prefix = "Ref #C-{$conversation->id} | {$customerName} ({$customerPhone})";
            $originalCaption = (string) data_get($incomingMessage, "{$type}.caption", '');
            $caption = trim($prefix . ($originalCaption !== '' ? "\n" . $originalCaption : ''));
            $filename = (string) data_get($incomingMessage, 'document.filename', '');

            app(WhatsAppService::class)->sendMediaById(
                $agentPhone,
                $type,
                $mediaId,
                in_array($type, ['image', 'video', 'document'], true) ? ($caption !== '' ? $caption : null) : null,
                $filename !== '' ? $filename : null
            );
        } catch (\Throwable $e) {
            Log::warning('Personal bridge forward failed', [
                'conversation_id' => (int) ($conversation->id ?? 0),
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function isPersonalBridgeEnabledForTenant(int $tenantId): bool
    {
        if ($tenantId <= 0) {
            return false;
        }

        return app(FeatureGate::class)->isEnabled('PERSONAL_NUMBER_BRIDGE', $tenantId);
    }

    private function isWithinPersonalBridgeWindow(User $agent, int $tenantId): bool
    {
        $windowEnabled = (bool) ($agent->personal_bridge_enabled ?? false);
        if (!$windowEnabled) {
            // No time window configured => always eligible.
            return true;
        }

        $startRaw = (string) ($agent->personal_bridge_start_time ?? '');
        $endRaw = (string) ($agent->personal_bridge_end_time ?? '');
        if ($startRaw === '' || $endRaw === '') {
            return false;
        }

        $timezone = $this->tenantTimezone($tenantId);
        $now = now($timezone);

        $start = Carbon::parse($now->toDateString() . ' ' . $startRaw, $timezone);
        $end = Carbon::parse($now->toDateString() . ' ' . $endRaw, $timezone);

        if ($start->equalTo($end)) {
            return false;
        }

        // Normal window (e.g., 10:00 -> 16:00).
        if ($start->lt($end)) {
            return $now->gte($start) && $now->lt($end);
        }

        // Overnight window (e.g., 22:00 -> 06:00).
        return $now->gte($start) || $now->lt($end);
    }

    private function tenantTimezone(int $tenantId): string
    {
        $fallback = (string) config('app.timezone', 'Asia/Dubai');
        if ($tenantId <= 0) {
            return $fallback;
        }

        $tenant = SaasTenant::query()->find($tenantId);
        return (string) ($tenant?->timezone ?: $fallback);
    }

    private function isAgentPersonalNumberSender(string $from, int $tenantId): bool
    {
        if ($tenantId <= 0 || $from === '') {
            return false;
        }

        $plain = ltrim($from, '+');
        $variants = array_values(array_unique([
            $from,
            $plain,
            '+' . $plain,
        ]));

        return User::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('personal_number', 1)
            ->whereIn('mobile_number', $variants)
            ->exists();
    }


private function normalizeResponse($response): array
{
    // Decode JSON if string
    if (is_string($response)) {
        $response = json_decode($response, true);
    }

    // If it's an indexed array like your second API format
    if (is_array($response) && isset($response[0]) && is_array($response[0])) {
        $normalized = [];
        foreach ($response as $index => $item) {
            $normalized[(string) $index] = $item;
        }
        return $normalized;
    }

    // Already normalized or invalid
    return (array) $response;
}


}
