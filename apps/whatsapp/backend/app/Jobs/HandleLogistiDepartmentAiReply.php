<?php

namespace App\Jobs;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Department;
use App\Models\Message;
use App\Models\SaasTenant;
use App\Services\Tenancy\TenantContext;
use App\Services\Tenancy\TenantDatabaseManager;
use App\Services\WhatsAppService;
use App\Services\Logisti\IntakeWorkflow;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class HandleLogistiDepartmentAiReply implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 120;
    public string $queuedAt;

    public function __construct(public int $conversationId, public int $contactId, public int $agentId, public string $messageText)
    {
        $this->queuedAt = now()->toISOString();
    }

    public function handle(TenantContext $context, TenantDatabaseManager $databases, WhatsAppService $whatsapp, IntakeWorkflow $workflow): void
    {
        $conversation = Conversation::withoutGlobalScope('tenant')->find($this->conversationId);
        if (! $conversation || ! $conversation->tenant_id || (int) $conversation->contact_id !== $this->contactId || $conversation->logisti_ai_handoff_at || $conversation->awaiting_dept) return;
        $tenant = SaasTenant::find($conversation->tenant_id);
        if (! $tenant || $tenant->db_mode === 'dedicated') return;
        $context->setTenant($tenant);
        $databases->configureForTenant($tenant);
        $department = Department::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->find($conversation->department_id);
        $contact = Contact::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->find($this->contactId);
        if (! $contact || ! $department || (int) $department->logisti_ai_agent_id !== $this->agentId) return;
        if ($conversation->last_agent_reply_at && $conversation->last_agent_reply_at->greaterThan($this->queuedAt)) return;
        $token = (string) config('services.logisti.integration_token');
        $url = rtrim((string) config('services.logisti.identity_url'), '/');
        if ($token === '' || $url === '') return;
        try {
            $sessionMessages = Message::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)->where('conversation_id', $conversation->id)
                ->whereIn('type', ['initiate', 'text', 'location'])->orderByDesc('created_at')->orderByDesc('id')->limit(30)->get();
            $referral = null;
            $coordinates = null;
            $laterCityMessage = false;
            foreach ($sessionMessages as $item) {
                if ($item->type === 'initiate') break;
                if ($item->direction === 'in' && $item->type === 'text' && preg_match('/دبي|dubai|أبو ظبي|ابو ظبي|abu\s*dhabi|الشارقة|sharjah|عجمان|ajman|الفجيرة|fujairah|رأس الخيمة|راس الخيمة|ras\s*al\s*khaimah|أم القيوين|ام القيوين|umm\s*al\s*quwain/iu', (string) $item->body)) $laterCityMessage = true;
                if ($department->slug === 'sales' && $item->direction === 'in' && $item->type === 'location' && ! $coordinates && ! $laterCityMessage) $coordinates = $item->metadata['location'] ?? null;
                if ($item->direction === 'in' && ! $referral && ! empty($item->metadata['referral'])) $referral = $item->metadata['referral'];
            }
            $rentalMode = (bool) (config('services.rental_document_collection') || config('services.rental_demo'));
            $state = [];
            $workflowSlug = null;
            if (! $rentalMode) {
                $workflowInput = mb_substr($this->messageText, 0, 10000);
                $workflowSlug = $workflow->forDepartment($department->logisti_workflow_slug);
                $state = $workflow->process($conversation, $contact, $workflowInput, $workflowSlug, $referral, $coordinates);
            }
            $request = ['agent_id' => $this->agentId, 'message' => $this->messageText, 'language' => $conversation->conversation_language ?: 'en'];
            if (! $rentalMode && in_array($department->slug, ['customer-success', 'sales'], true)) {
                $request['workflow_context'] = \Illuminate\Support\Arr::only($state, ['location', 'quantity_sqm', 'warehouses']);
            }
            $requestDocuments = $rentalMode && config('services.rental_document_collection') && $department->slug === 'sales'
                && preg_match('/\b(book|reserve)\b|أحجز|احجز|أريد الحجز|اريد الحجز/iu', $this->messageText)
                && ! preg_match('/\b(cancel|cancelled|cancellation|refund)\b|إلغاء|الغاء|الغي/iu', $this->messageText)
                && ! \App\Services\RentalDocumentRequests::active($conversation);
            if ($requestDocuments) {
                $reply = \App\Services\RentalDocumentRequests::text(\App\Services\RentalDocumentRequests::DEFAULTS, $conversation->conversation_language ?: 'en');
            } elseif (! $rentalMode && $department->slug === 'sales') {
                $reply = app(\App\Services\Logisti\SalesReply::class)->compose($state, $conversation->conversation_language ?: 'en');
            } else {
                $response = Http::timeout(100)->withHeaders(['X-Support-Integration-Token' => $token])->acceptJson()->post($url.'/api/v1/integrations/support/ai-reply', $request)->throw();
                $reply = trim((string) $response->json('data.reply'));
            }
            $latest = Conversation::withoutGlobalScope('tenant')->find($this->conversationId);
            if (! $latest || $latest->logisti_ai_handoff_at || $latest->awaiting_dept || (int) $latest->department_id !== (int) $department->id || ($latest->last_agent_reply_at && $latest->last_agent_reply_at->greaterThan($this->queuedAt)) || $reply === '') return;
            $to = (string) ($contact->phone_e164 ?: $contact->wa_id);
            if ($to === '') return;
            $whatsapp->sendText($to, $reply);
            Message::create(['id' => (string) Str::ulid(), 'tenant_id' => $tenant->id, 'conversation_id' => $latest->id, 'direction' => 'out', 'type' => 'text', 'body' => $reply, 'send_status' => 'sent', 'sent_at' => now(), 'metadata' => ['logisti_ai_agent_id' => $this->agentId]]);
            $latest->update(['last_message_at' => now()]);
            if ($requestDocuments) \App\Services\RentalDocumentRequests::record($latest, \App\Services\RentalDocumentRequests::DEFAULTS);
            if ($rentalMode && $department->slug === 'emergency' && ! $latest->assigned_to) {
                $latest->update(['logisti_ai_handoff_at' => now(), 'status' => 'awaiting']);
            }
            if (! $rentalMode && $department->slug === 'sales' && ! empty($state['share_url']) && ($state['shared_selection'] ?? null) !== ($state['share_selection'] ?? null)) {
                $latest->refresh();
                if (! $latest->logisti_ai_handoff_at && ! $latest->assigned_to && (int) $latest->department_id === (int) $department->id) {
                    $shareText = $latest->conversation_language === 'ar' ? 'يمكنك الاطلاع على خيارات المستودعات المختارة هنا: ' : 'View your selected warehouse options here: ';
                    $shareText .= $state['share_url'];
                    $whatsapp->sendText($to, $shareText);
                    Message::create(['id' => (string) Str::ulid(), 'tenant_id' => $tenant->id, 'conversation_id' => $latest->id, 'direction' => 'out', 'type' => 'text', 'body' => $shareText, 'send_status' => 'sent', 'sent_at' => now(), 'metadata' => ['warehouse_share' => true]]);
                    $key = ['tenant_id' => $tenant->id, 'conversation_id' => $latest->id, 'workflow_slug' => $workflowSlug];
                    $record = \Illuminate\Support\Facades\DB::table('whatsapp_intake_workflow_states')->where($key)->first();
                    if ($record) {
                        $current = json_decode($record->state, true) ?: [];
                        if (($current['share_selection'] ?? null) === $state['share_selection']) {
                            $current['shared_selection'] = $state['share_selection'];
                            \Illuminate\Support\Facades\DB::table('whatsapp_intake_workflow_states')->where($key)->update(['state' => json_encode($current, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
                        }
                    }
                }
            }
        } catch (\Throwable $exception) {
            Log::warning('LOGISTI department AI reply failed; queuing for human assistance.', ['conversation_id' => $this->conversationId, 'error' => $exception->getMessage()]);
            $latest = Conversation::withoutGlobalScope('tenant')->find($this->conversationId);
            if ($latest && ! $latest->logisti_ai_handoff_at && ! $latest->assigned_to && (int) $latest->department_id === (int) $department->id) {
                $latest->update(['logisti_ai_handoff_at' => now(), 'status' => 'awaiting']);
                $to = (string) ($contact->phone_e164 ?: $contact->wa_id);
                if ($to !== '') {
                    $whatsapp->sendText($to, $latest->conversation_language === 'ar' ? 'المساعد غير متاح حالياً. طلبك في قائمة الانتظار لفريق الدعم.' : 'The assistant is unavailable. Your request has been queued for our support team.');
                }
            }
        }
    }
}
