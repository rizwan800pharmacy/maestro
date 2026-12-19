<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CallSetting;
use App\Services\FeatureGate;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\Request;

class CallController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly FeatureGate $featureGate
    ) {
    }

    public function runtimeConfig(Request $request)
    {
        $user = $request->user();
        $tenantId = (int) ($user?->tenant_id ?: $this->tenantContext->tenantId() ?: 0);

        if ($tenantId <= 0) {
            return response()->json([
                'enabled' => false,
                'reason' => 'tenant_not_found',
            ]);
        }

        if (!$this->featureGate->isEnabled('OMNI_VOICE_AIRCALL', $tenantId)) {
            return response()->json([
                'enabled' => false,
                'reason' => 'feature_disabled',
            ]);
        }

        $setting = CallSetting::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('provider', 'aircall')
            ->first();

        if (!$setting) {
            return response()->json([
                'enabled' => false,
                'reason' => 'not_configured',
            ]);
        }

        $json = is_array($setting->settings_json) ? $setting->settings_json : [];

        return response()->json([
            'enabled' => (bool) $setting->enabled,
            'provider' => $setting->provider,
            'mode' => (string) ($json['dialer_mode'] ?? 'sdk'),
            'fallback_tel' => (bool) ($json['fallback_tel'] ?? true),
            'sdk' => [
                'enabled' => (bool) ($json['sdk_enabled'] ?? true),
                'provider' => (string) ($json['sdk_provider'] ?? 'aircall_everywhere'),
                'script_url' => (string) ($json['sdk_script_url'] ?? ''),
                'global_object' => (string) ($json['sdk_global_object'] ?? 'AircallPhone'),
                'open_method' => (string) ($json['sdk_open_method'] ?? 'show'),
                'dial_method' => (string) ($json['sdk_dial_method'] ?? 'dial'),
                'workspace_size' => (string) ($json['workspace_size'] ?? 'big'),
            ],
        ]);
    }
}
