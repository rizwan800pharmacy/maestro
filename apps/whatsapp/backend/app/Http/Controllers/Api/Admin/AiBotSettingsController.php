<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiSetting;
use App\Services\AI\InternalAiClient;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class AiBotSettingsController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly InternalAiClient $internalAiClient
    ) {
    }

    private function resolveTenantContext(Request $request): array
    {
        $authUser = $request->user();
        $isSuperAdmin = (bool) ($authUser?->is_super_admin ?? false);
        $tenantId = (int) ($authUser?->tenant_id ?: $this->tenantContext->tenantId() ?: 0);

        if ($tenantId <= 0 && !$isSuperAdmin) {
            abort(422, 'Tenant context not found for current user.');
        }

        return [$tenantId, $isSuperAdmin];
    }

    public function show(Request $request)
    {
        [$tenantId] = $this->resolveTenantContext($request);

        $setting = AiSetting::query()
            ->withoutGlobalScope('tenant')
            ->firstOrCreate(
                ['tenant_id' => $tenantId],
                [
                    'enabled' => false,
                    'provider' => 'internal',
                    'model' => 'internal-default',
                    'endpoint_url' => (string) config('ai.internal_endpoint', ''),
                    'confidence_threshold' => 0.70,
                    'handoff_on_low_confidence' => true,
                    'max_auto_replies' => 2,
                ]
            );

        return response()->json($this->serializeSetting($setting));
    }

    public function update(Request $request)
    {
        [$tenantId] = $this->resolveTenantContext($request);

        $data = $request->validate([
            'enabled' => 'required|boolean',
            'provider' => 'nullable|string|max:40',
            'model' => 'nullable|string|max:120',
            'endpoint_url' => 'nullable|url|max:2048',
            'api_key' => 'nullable|string|max:4096',
            'clear_api_key' => 'nullable|boolean',
            'confidence_threshold' => 'required|numeric|min:0|max:1',
            'handoff_on_low_confidence' => 'required|boolean',
            'max_auto_replies' => 'required|integer|min:1|max:10',
            'system_prompt' => 'nullable|string|max:20000',
            'business_context' => 'nullable|string|max:20000',
            'allowed_topics' => 'nullable|array',
            'allowed_topics.*' => 'string|max:120',
            'blocked_topics' => 'nullable|array',
            'blocked_topics.*' => 'string|max:120',
        ]);

        $setting = AiSetting::query()
            ->withoutGlobalScope('tenant')
            ->firstOrNew(['tenant_id' => $tenantId]);

        $setting->fill([
            'tenant_id' => $tenantId,
            'enabled' => (bool) $data['enabled'],
            'provider' => !empty($data['provider']) ? $data['provider'] : 'internal',
            'model' => !empty($data['model']) ? $data['model'] : 'internal-default',
            'endpoint_url' => $data['endpoint_url'] ?? null,
            'confidence_threshold' => (float) $data['confidence_threshold'],
            'handoff_on_low_confidence' => (bool) $data['handoff_on_low_confidence'],
            'max_auto_replies' => (int) $data['max_auto_replies'],
            'system_prompt' => $data['system_prompt'] ?? null,
            'business_context' => $data['business_context'] ?? null,
            'allowed_topics' => $data['allowed_topics'] ?? null,
            'blocked_topics' => $data['blocked_topics'] ?? null,
            'updated_by' => (int) ($request->user()?->id ?: 0) ?: null,
        ]);

        $clearApiKey = (bool) ($data['clear_api_key'] ?? false);
        if ($clearApiKey) {
            $setting->api_key_enc = null;
        } elseif (!empty($data['api_key'])) {
            $setting->api_key_enc = Crypt::encryptString((string) $data['api_key']);
        }

        $setting->save();

        return response()->json($this->serializeSetting($setting));
    }

    public function testReply(Request $request)
    {
        [$tenantId] = $this->resolveTenantContext($request);
        $data = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $setting = AiSetting::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$setting) {
            return response()->json(['message' => 'AI settings not found for tenant.'], 422);
        }

        $payload = [
            'tenant_id' => $tenantId,
            'conversation_id' => null,
            'contact' => [
                'id' => null,
                'name' => 'Test User',
                'phone' => '',
            ],
            'message' => (string) $data['message'],
            'config' => [
                'provider' => $setting->provider,
                'model' => $setting->model,
                'system_prompt' => $setting->system_prompt,
                'business_context' => $setting->business_context,
                'allowed_topics' => $setting->allowed_topics,
                'blocked_topics' => $setting->blocked_topics,
                'confidence_threshold' => (float) $setting->confidence_threshold,
                'max_auto_replies' => (int) $setting->max_auto_replies,
            ],
        ];

        $result = $this->internalAiClient->generateReply($setting, $payload);

        return response()->json([
            'result' => $result,
        ]);
    }

    private function serializeSetting(AiSetting $setting): array
    {
        return [
            'id' => $setting->id,
            'tenant_id' => $setting->tenant_id,
            'enabled' => (bool) $setting->enabled,
            'provider' => $setting->provider,
            'model' => $setting->model,
            'endpoint_url' => $setting->endpoint_url,
            'confidence_threshold' => (float) $setting->confidence_threshold,
            'handoff_on_low_confidence' => (bool) $setting->handoff_on_low_confidence,
            'max_auto_replies' => (int) $setting->max_auto_replies,
            'system_prompt' => $setting->system_prompt,
            'business_context' => $setting->business_context,
            'allowed_topics' => $setting->allowed_topics ?? [],
            'blocked_topics' => $setting->blocked_topics ?? [],
            'api_key_configured' => !empty($setting->api_key_enc),
            'updated_at' => optional($setting->updated_at)?->toIso8601String(),
        ];
    }
}
