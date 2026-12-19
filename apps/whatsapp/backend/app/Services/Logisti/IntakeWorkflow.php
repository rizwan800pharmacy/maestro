<?php

namespace App\Services\Logisti;

use App\Models\Contact;
use App\Models\Conversation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Executes data-gathering nodes of the WhatsApp intake definition. */
class IntakeWorkflow
{
    public function __construct(private WorkflowDefinitions $definitions) {}

    /** Resolve only message-triggered department workflows for WhatsApp. */
    public function forDepartment(?string $configuredSlug): string
    {
        if (! $configuredSlug) return 'whatsapp-logistics-intake';
        $definition = $this->definitions->active($configuredSlug);
        return ($definition['trigger_type'] ?? '') === 'inbox.message.received' ? $configuredSlug : 'whatsapp-logistics-intake';
    }

    public function process(Conversation $conversation, Contact $contact, string $message, string $slug = 'whatsapp-logistics-intake', ?array $referral = null, ?array $coordinates = null): array
    {
        $workflow = $this->definitions->active($slug);
        if (($workflow['trigger_type'] ?? '') !== 'inbox.message.received') {
            throw new RuntimeException('WhatsApp intake workflow has an incompatible trigger.');
        }
        $nodes = collect(data_get($workflow, 'definition.nodes', []))->pluck('key')->filter()->all();
        $supported = ['inbox.message.received', 'whatsapp.ask_language', 'logisti.lookup_contact', 'whatsapp.ask_department', 'ai.collect_requirements', 'warehouse.match', 'crm.create_lead', 'warehouse.create_share_link', 'department.handoff'];
        if (array_diff($nodes, $supported)) {
            throw new RuntimeException('WhatsApp intake contains unsupported workflow nodes.');
        }
        $tenantId = (int) $conversation->tenant_id;
        $conversationId = (int) $conversation->id;
        $record = DB::table('whatsapp_intake_workflow_states')->where(['tenant_id' => $tenantId, 'conversation_id' => $conversationId, 'workflow_slug' => $slug])->first();
        $state = $record ? (json_decode($record->state, true) ?: []) : [];
        $state['session_id'] ??= (string) \Illuminate\Support\Str::ulid();
        $url = rtrim((string) config('services.logisti.identity_url'), '/');
        $token = (string) config('services.logisti.integration_token');
        $client = fn () => Http::timeout(8)->acceptJson()->withHeaders(['X-Support-Integration-Token' => $token]);
        $phone = (string) ($contact->phone_e164 ?: $contact->wa_id);

        if (in_array('logisti.lookup_contact', $nodes, true) && ! array_key_exists('customer_matched', $state)) {
            $result = $client()->get($url.'/api/v1/integrations/support/contact', ['phone' => $phone])->throw();
            $state['customer_matched'] = (bool) $result->json('meta.matched', false);
        }
        if (preg_match('/(?:Reference|المرجع)\s*:\s*([A-Za-z0-9-]{2,40})/iu', $message, $ref)) $state['requested_warehouse_reference'] = strtoupper($ref[1]);
        if (in_array('ai.collect_requirements', $nodes, true)) {
            $locations = ['Dubai' => '/دبي|dubai/iu', 'Abu Dhabi' => '/أبو ظبي|ابو ظبي|abu\s*dhabi/iu', 'Sharjah' => '/الشارقة|sharjah/iu', 'Ajman' => '/عجمان|ajman/iu', 'Ras Al Khaimah' => '/رأس الخيمة|راس الخيمة|ras\s*al\s*khaimah/iu', 'Fujairah' => '/الفجيرة|fujairah/iu', 'Umm Al Quwain' => '/أم القيوين|ام القيوين|umm\s*al\s*quwain/iu'];
            $earliest = PHP_INT_MAX;
            foreach ($locations as $city => $pattern) {
                if (preg_match($pattern, $message, $found, PREG_OFFSET_CAPTURE) && $found[0][1] < $earliest) { $state['location'] = $city; $earliest = $found[0][1]; }
            }
            if (preg_match('/(\d+(?:\.\d+)?)\s*(?:sqm|sq\.?\s*m(?:et(?:er|re)s?)?|square\s*met(?:er|re)s?|متر\s*مربع)/iu', $message, $match)) {
                $quantity = (float) $match[1];
                if ($quantity > 0 && $quantity <= 10000000) $state['quantity_sqm'] = $quantity;
            }
        }
        $lat = $coordinates['lat'] ?? null;
        $lng = $coordinates['lng'] ?? null;
        $hasCoordinates = is_numeric($lat) && is_numeric($lng) && (float) $lat >= -90 && (float) $lat <= 90 && (float) $lng >= -180 && (float) $lng <= 180;
        if ($hasCoordinates && in_array('warehouse.match', $nodes, true)) {
            $state['location'] = 'Shared WhatsApp location';
            $params = ['latitude' => (float) $lat, 'longitude' => (float) $lng];
            if (! empty($state['quantity_sqm'])) $params['quantity'] = $state['quantity_sqm'];
            $result = $client()->get($url.'/api/v1/warehouses/nearby', $params)->throw();
            $state['warehouses'] = collect($result->json('data', []))->take(5)->map(fn ($w) => ['id' => $w['id'], 'name' => $w['name'], 'city' => $w['city'] ?? null, 'distance_km' => $w['distance_km'] ?? null])->values()->all();
            if (empty($state['warehouses'])) unset($state['share_url'], $state['share_selection']);
        } elseif (in_array('warehouse.match', $nodes, true) && ! empty($state['location']) && ! empty($state['quantity_sqm'])) {
            $result = $client()->get($url.'/api/v1/warehouses', ['location' => $state['location'], 'quantity' => $state['quantity_sqm'], 'unit' => 'sqm'])->throw();
            $state['warehouses'] = collect($result->json('data', []))->take(5)->map(fn ($w) => ['id' => $w['id'], 'name' => $w['name'], 'city' => $w['city'] ?? null, 'reference' => $w['reference'] ?? null])->values()->all();
        }
        if (! empty($state['requested_warehouse_reference']) && ! empty($state['warehouses'])) {
            $state['warehouses'] = collect($state['warehouses'])->sortBy(fn ($warehouse) => ($warehouse['reference'] ?? null) === $state['requested_warehouse_reference'] ? 0 : 1)->values()->all();
        }
        if (empty($state['warehouses'])) unset($state['share_url'], $state['share_selection'], $state['shared_selection']);
        if (in_array('crm.create_lead', $nodes, true) && empty($state['lead_id'])) {
            $attribution = $referral ? ['meta_referral' => $referral] : [];
            if (preg_match('/\[LOGISTI:([0-9A-HJKMNP-TV-Z]{26}\.[a-f0-9]{16})\]/', $message, $matches)) $attribution['social_post_token'] = $matches[1];
            $result = $client()->post($url.'/api/v1/integrations/support/leads', ['phone' => $phone, 'name' => $contact->name ?: $phone, 'message' => mb_substr($message, 0, 5000), 'source' => 'whatsapp', 'attribution' => $attribution, 'integration_key' => "whatsapp:{$tenantId}:{$conversationId}:{$state['session_id']}"])->throw();
            $state['lead_id'] = $result->json('data.lead_id');
        }
        if (in_array('warehouse.create_share_link', $nodes, true) && ! empty($state['warehouses']) && ! empty($state['lead_id'])) {
            $ids = array_column($state['warehouses'], 'id');
            $selection = hash('sha256', json_encode($ids, JSON_THROW_ON_ERROR));
            if (($state['share_selection'] ?? null) !== $selection || empty($state['share_url'])) {
                $result = $client()->post($url.'/api/v1/integrations/support/warehouse-shares', [
                    'external_key' => "sales:{$tenantId}:{$conversationId}:{$state['session_id']}:{$selection}",
                    'warehouse_ids' => $ids, 'lead_id' => $state['lead_id'],
                ])->throw();
                $state['share_url'] = $result->json('data.url');
                $state['share_selection'] = $selection;
            }
        }
        $state['workflow_version'] = $workflow['updated_at'] ?? null;
        $state['status'] = in_array('ai.collect_requirements', $nodes, true) && (empty($state['location']) || empty($state['quantity_sqm'])) ? 'waiting' : 'completed';
        DB::table('whatsapp_intake_workflow_states')->updateOrInsert(['tenant_id' => $tenantId, 'conversation_id' => $conversationId, 'workflow_slug' => $slug], ['state' => json_encode($state, JSON_THROW_ON_ERROR), 'updated_at' => now(), 'created_at' => $record?->created_at ?? now()]);
        $runKey = 'whatsapp:'.$tenantId.':'.$conversationId.':'.hash('sha256', json_encode($state, JSON_THROW_ON_ERROR));
        $client()->post($url.'/api/v1/integrations/support/workflow-runs', ['workflow_slug' => $slug, 'external_key' => $runKey, 'status' => $state['status'], 'output' => $state])->throw();
        return $state;
    }
}
