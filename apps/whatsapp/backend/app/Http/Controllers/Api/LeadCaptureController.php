<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\CrmLead;
use App\Models\CrmLeadAttribution;
use App\Models\CrmLeadSource;
use App\Models\CrmLeadStage;
use App\Models\SaasTenant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;

class LeadCaptureController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tenant_id' => 'nullable|integer|exists:saas_tenants,id',
            'tenant_slug' => 'nullable|string|max:100',
            'name' => 'nullable|string|max:191',
            'phone' => 'required|string|max:50',
            'message' => 'nullable|string|max:500',
            'source_channel' => 'nullable|string|max:50',
            'source_platform' => 'nullable|string|max:100',
            'campaign' => 'nullable|string|max:191',
            'utm_source' => 'nullable|string|max:191',
            'utm_medium' => 'nullable|string|max:191',
            'utm_campaign' => 'nullable|string|max:191',
            'utm_term' => 'nullable|string|max:191',
            'utm_content' => 'nullable|string|max:191',
            'gclid' => 'nullable|string|max:191',
            'fbclid' => 'nullable|string|max:191',
            'landing_url' => 'nullable|string|max:500',
            'referrer_url' => 'nullable|string|max:500',
            'whatsapp_prefill' => 'nullable|string|max:500',
        ]);

        $tenant = $this->resolveTenant($validated);
        $tenantId = (int) $tenant->id;
        $phone = $this->normalizePhone((string) $validated['phone']);
        $sourceChannel = (string) ($validated['source_channel'] ?? 'website');

        $source = CrmLeadSource::query()->firstOrCreate(
            ['tenant_id' => $tenantId, 'name' => ucfirst($sourceChannel)],
            ['type' => $sourceChannel, 'is_active' => true]
        );

        $contact = Contact::query()->withoutGlobalScope('tenant')->updateOrCreate(
            ['phone_e164' => $phone],
            [
                'tenant_id' => $tenantId,
                'wa_id' => $phone,
                'source_id' => $sourceChannel,
                'status' => 'lead',
                'name' => $validated['name'] ?? null,
            ]
        );

        $stageId = (int) CrmLeadStage::query()
            ->where('tenant_id', $tenantId)
            ->orderBy('position')
            ->value('id');

        if ($stageId <= 0) {
            $stage = CrmLeadStage::query()->create([
                'tenant_id' => $tenantId,
                'name' => 'New',
                'position' => 1,
                'is_won' => false,
                'is_lost' => false,
            ]);
            $stageId = (int) $stage->id;
        }

        $lead = CrmLead::query()->create([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'title' => $validated['message'] ?? ('Website lead - ' . ($validated['name'] ?? $phone)),
            'value_decimal' => null,
            'currency' => 'AED',
            'stage_id' => $stageId,
            'source_id' => $source->id,
            'status' => 'open',
        ]);

        $trackingToken = (string) Str::uuid();
        $attribution = CrmLeadAttribution::query()->create([
            'tenant_id' => $tenantId,
            'lead_id' => $lead->id,
            'contact_id' => $contact->id,
            'tracking_token' => $trackingToken,
            'source_channel' => $sourceChannel,
            'source_platform' => $validated['source_platform'] ?? null,
            'campaign' => $validated['campaign'] ?? null,
            'utm_source' => $validated['utm_source'] ?? null,
            'utm_medium' => $validated['utm_medium'] ?? null,
            'utm_campaign' => $validated['utm_campaign'] ?? null,
            'utm_term' => $validated['utm_term'] ?? null,
            'utm_content' => $validated['utm_content'] ?? null,
            'gclid' => $validated['gclid'] ?? null,
            'fbclid' => $validated['fbclid'] ?? null,
            'landing_url' => $validated['landing_url'] ?? null,
            'referrer_url' => $validated['referrer_url'] ?? null,
            'whatsapp_prefill' => $validated['whatsapp_prefill'] ?? null,
            'raw_payload_json' => $request->all(),
        ]);

        $this->syncToLogisti($validated, $sourceChannel);

        return response()->json([
            'success' => true,
            'data' => [
                'lead' => $lead->load(['contact:id,name,phone_e164', 'source:id,name,type']),
                'attribution' => $attribution,
                'tracking_token' => $trackingToken,
            ],
        ], 201);
    }

    private function syncToLogisti(array $validated, string $sourceChannel): void
    {
        $url = rtrim((string) config('services.logisti.identity_url'), '/') . '/api/v1/integrations/support/leads';
        $token = (string) config('services.logisti.integration_token');
        if ($token === '' || $url === '/api/v1/integrations/support/leads') return;
        try {
            Http::timeout(3)->acceptJson()->withHeaders(['X-Support-Integration-Token' => $token])->post($url, [
                'name' => $validated['name'] ?? null, 'phone' => $validated['phone'], 'message' => $validated['message'] ?? null,
                'source' => $sourceChannel, 'campaign' => $validated['campaign'] ?? $validated['utm_campaign'] ?? null,
                'attribution' => array_filter(collect($validated)->only(['source_platform','utm_source','utm_medium','utm_campaign','utm_term','utm_content','gclid','fbclid','landing_url','referrer_url'])->all()),
            ]);
        } catch (\Throwable) {
            // A LOGISTI sync failure must never prevent WhatsApp lead capture.
        }
    }

    private function resolveTenant(array $validated): SaasTenant
    {
        if (!empty($validated['tenant_id'])) {
            return SaasTenant::query()->findOrFail((int) $validated['tenant_id']);
        }

        if (!empty($validated['tenant_slug'])) {
            return SaasTenant::query()->where('slug', $validated['tenant_slug'])->firstOrFail();
        }

        return SaasTenant::query()->where('is_default', true)->firstOrFail();
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9+]/', '', trim($phone)) ?: trim($phone);
        return str_starts_with($phone, '+') ? $phone : '+' . ltrim($phone, '+');
    }
}
