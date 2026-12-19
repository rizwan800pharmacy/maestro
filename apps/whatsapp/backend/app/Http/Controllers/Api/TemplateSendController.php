<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\WaTemplate;
use App\Services\WhatsAppService;
use App\Services\Tenancy\TenantContext;

class TemplateSendController extends Controller
{
    public function __construct(
        private WhatsAppService $wa,
        private TenantContext $tenantContext
    ) {}

    public function send(Request $r)
    {
        $data = $r->validate([
            'to'         => 'required|string',
            'name'       => 'required|string',
            'language'   => 'sometimes|string|size:2',
            'components' => 'sometimes|array',
            'params'     => 'sometimes|array',
            'params.*'   => 'string',
        ]);

        Log::info('External template send request', ['data' => $data]);

        // Find template if it exists
        $tpl = WaTemplate::where('name', $data['name'])->first();
        Log::info('Template lookup', ['name' => $data['name'], 'found' => $tpl ? 'yes' : 'no', 'id' => $tpl?->id]);

        // Build components from params if not provided
        $components = $data['components'] ?? null;
        if ($components === null) {
            $components = [];
            $params = array_values($data['params'] ?? []);

            if (count($params) > 0) {
                $components[] = [
                    'type' => 'body',
                    'parameters' => array_map(fn ($t) => ['type' => 'text', 'text' => $t], $params),
                ];
            }

            // If no params at all, omit components
            if (empty($components)) {
                $components = null;
            }
        }

        // Detect Flow template
        $isFlowTemplate = false;
        $flowData = [];
        $flowHeader = "";
        $flowBody = "";
        $flowFooter = "";

        if ($tpl && !empty($tpl->core_json['components'])) {
            foreach ($tpl->core_json['components'] as $component) {
                if (isset($component['buttons'])) {
                    foreach ($component['buttons'] as $btn) {
                        if (strtoupper($btn['type']) === 'FLOW') {
                            $isFlowTemplate = true;
                            $flowData = $btn;
                        }
                    }
                }
                if (strtoupper($component['type']) === 'HEADER') {
                    $flowHeader = $component['text'] ?? "";
                }
                if (strtoupper($component['type']) === 'BODY') {
                    $flowBody = $component['text'] ?? "";
                }
                if (strtoupper($component['type']) === 'FOOTER') {
                    $flowFooter = $component['text'] ?? "";
                }
            }
        }

        Log::info('Flow detection', [
            'isFlowTemplate' => $isFlowTemplate,
            'flowData' => $flowData,
            'components' => $components
        ]);

        $tenantId = (int) ($this->tenantContext->tenantId() ?: 0);
        $to = preg_replace('/\D+/', '', (string) $data['to']);

        $contactLookup = ['wa_id' => $to];
        if ($tenantId > 0) {
            $contactLookup['tenant_id'] = $tenantId;
        }

        $contact = Contact::firstOrCreate(
            $contactLookup,
            [
                'tenant_id' => $tenantId > 0 ? $tenantId : null,
                'phone_e164' => $to,
                'source_id' => 'whatsapp:' . $to,
                'status' => 'active',
                'locale' => 'en',
            ]
        );

        if (empty($contact->source_id) || empty($contact->status) || ($tenantId > 0 && empty($contact->tenant_id))) {
            $contact->fill([
                'tenant_id' => $contact->tenant_id ?: ($tenantId > 0 ? $tenantId : null),
                'source_id' => $contact->source_id ?: ('whatsapp:' . $to),
                'status' => $contact->status ?: 'active',
            ])->save();
        }

        $conversationLookup = ['contact_id' => $contact->id];
        if ($tenantId > 0) {
            $conversationLookup['tenant_id'] = $tenantId;
        }

        $conv = Conversation::firstOrCreate($conversationLookup, [
            'tenant_id' => $tenantId > 0 ? $tenantId : null,
            'status' => 'open',
        ]);

        // Render template body with parameters
        $renderedBody = $data['name']; // fallback to name
        if ($tpl && $tpl->template) {
            $renderedBody = $tpl->template;
            $params = array_values($data['params'] ?? []);
            foreach ($params as $index => $value) {
                $placeholder = '{{' . ($index + 1) . '}}';
                $renderedBody = str_replace($placeholder, $value, $renderedBody);
            }
        }

        $messageData = [
            'id' => (string) Str::ulid(),
            'conversation_id' => $conv->id,
            'direction' => 'out',
            'type' => 'template',
            'body' => $renderedBody, // rendered template text for UI preview
            'template_name' => $data['name'],
            'template_language' => $data['language'] ?? 'en',
            'template_components' => $components ?? [],
            'send_status' => 'queued',
            'metadata' => [
                'language' => $data['language'] ?? 'en',
                'template_id' => $tpl?->id,
                'components' => $components,
            ],
        ];

        Log::info('Creating message', ['data' => $messageData]);

        $msg = Message::create($messageData);

        Log::info('Message created', ['id' => $msg->id, 'template_name' => $msg->template_name]);

        // Send via appropriate method
        try {
            if ($isFlowTemplate) {
                $res = $this->wa->sendFlowTemplate($data['to'], $data['name'], $data['language'] ?? 'en', $flowHeader, $flowBody, $flowFooter, $flowData);
            } else {
                $res = $this->wa->sendTemplate($data['to'], $data['name'], $data['language'] ?? 'en', $components ?? []);
            }

            $wamid = \Illuminate\Support\Arr::get($res, 'messages.0.id');
        	$whatsappTimestamp = \Illuminate\Support\Arr::get($res, 'messages.0.timestamp');

            Log::info('WA API response', ['res' => $res, 'wamid' => $wamid, 'timestamp' => $whatsappTimestamp]);

            if (!$wamid) {
                throw new \RuntimeException('No message ID in WhatsApp response: ' . json_encode($res));
            }
        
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

            // $msg->update(['send_status' => 'sent', 'sent_at' => now(), 'wamid' => $wamid]);
        } catch (\Throwable $e) {
            Log::error('WA API error', ['error' => $e->getMessage()]);
            $msg->update(['send_status' => 'failed', 'error_message' => $e->getMessage()]);
            throw $e;
        }
    
            // Special handling for feedback_survey template
            if ($data['name'] === 'feedback_survey') {
                $conv->resolution_code = "Feedback survey sent";
                $conv->resolution_summary = "External API sent a feedback survey template to the customer.";
                $conv->resolved_at = now();
                $conv->status = "resolve";
                $conv->last_message_at = now();
                $conv->save();
    
                // Create resolve message
                Message::create([
                    'id' => (string) Str::ulid(),
                    'conversation_id' => $conv->id,
                    'direction' => 'out',
                    'type' => 'resolve',
                    'body' => 'External API',
                    'send_status' => 'read',
                    'metadata' => [
                        'resolution_code' => "Feedback survey sent",
                        'resolution_summary' => "External API sent a feedback survey template to the customer."
                    ],
                ]);
            } else {
                $conv->update([
                    'last_message_at' => now(),
                    'last_body' => $data['name'],
                ]);
            }
    
            return response()->json(['ok'=>true,'message_id'=>$msg->id]);
    }
}
