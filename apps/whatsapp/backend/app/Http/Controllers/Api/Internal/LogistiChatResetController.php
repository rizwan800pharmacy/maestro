<?php
namespace App\Http\Controllers\Api\Internal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LogistiChatResetController extends Controller
{
    public function __invoke(Request $request)
    {
        $token = (string) config('services.logisti.integration_token');
        $provided = (string) $request->header('X-Support-Integration-Token');
        abort_unless($token !== '' && $provided !== '' && hash_equals($token, $provided), 401);
        $data = $request->validate(['phone' => ['required', 'string', 'regex:/^\\+[1-9][0-9]{7,14}$/']]);
        $digits = substr($data['phone'], 1);
        $tenant = DB::table('saas_tenants')->where('is_default', 1)->first(['id', 'db_mode']);
        abort_unless($tenant && $tenant->db_mode === 'shared', 503, 'The LOGISTI support tenant is not configured.');
        $tenantId = (int) $tenant->id;
        return DB::transaction(function () use ($digits, $tenantId) {
            $contactIds = DB::table('contacts')->where('tenant_id', $tenantId)->get(['id', 'phone_e164', 'wa_id'])
                ->filter(fn ($c) => preg_replace('/\\D/', '', (string) $c->phone_e164) === $digits || preg_replace('/\\D/', '', (string) $c->wa_id) === $digits)->pluck('id');
            $conversationIds = DB::table('conversations')->where('tenant_id', $tenantId)->whereIn('contact_id', $contactIds)->pluck('id');
            $events = DB::table('crm_timeline_events')->where('tenant_id', $tenantId)->whereIn('contact_id', $contactIds)->get(['id', 'type', 'payload_json']);
            $createdLeadIds = $events->filter(fn ($e) => $e->type === 'lead_created_from_conversation')->map(function ($e) { $payload = json_decode((string) $e->payload_json, true) ?: []; return $payload['lead_id'] ?? null; })->filter()->all();
            $leads = DB::table('crm_leads')->where('tenant_id', $tenantId)->whereIn('contact_id', $contactIds)->where(fn ($q) => $q->whereIn('id', $createdLeadIds)->orWhere('title', 'like', 'WhatsApp Lead%'))->pluck('id');
            $eventIds = $events->filter(function ($event) use ($leads) {
                $payload = json_decode((string) $event->payload_json, true) ?: [];
                return str_starts_with($event->type, 'whatsapp_') || (isset($payload['lead_id']) && $leads->contains((int) $payload['lead_id']));
            })->pluck('id');
            DB::table('whatsapp_intake_workflow_states')->where('tenant_id', $tenantId)->whereIn('conversation_id', $conversationIds)->delete();
            DB::table('crm_timeline_events')->where('tenant_id', $tenantId)->whereIn('id', $eventIds)->delete();
            DB::table('crm_activities')->where('tenant_id', $tenantId)->whereIn('lead_id', $leads)->delete();
            DB::table('crm_leads')->where('tenant_id', $tenantId)->whereIn('id', $leads)->delete();
            $messages = DB::table('messages')->whereIn('conversation_id', $conversationIds)->count();
            DB::table('conversations')->where('tenant_id', $tenantId)->whereIn('id', $conversationIds)->delete();
            return response()->json(['data' => ['tenant_id' => $tenantId, 'conversation_ids' => $conversationIds->values(), 'conversations' => $conversationIds->count(), 'messages' => $messages, 'pipeline_leads' => $leads->count()]]);
        });
    }
}
