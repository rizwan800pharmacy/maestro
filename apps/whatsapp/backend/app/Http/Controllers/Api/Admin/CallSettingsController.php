<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\CallSetting;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class CallSettingsController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext
    ) {
    }

    private function resolveTenantId(Request $request): int
    {
        $tenantId = (int) ($request->user()?->tenant_id ?: $this->tenantContext->tenantId() ?: 0);
        if ($tenantId <= 0) {
            abort(422, 'Tenant context not found for current user.');
        }

        return $tenantId;
    }

    public function show(Request $request)
    {
        $tenantId = $this->resolveTenantId($request);

        $setting = CallSetting::query()
            ->withoutGlobalScope('tenant')
            ->firstOrCreate(
                ['tenant_id' => $tenantId, 'provider' => 'aircall'],
                [
                    'enabled' => false,
                    'api_base_url' => 'https://api.aircall.io/v1',
                    'settings_json' => [],
                ]
            );

        return response()->json($this->serialize($setting));
    }

    public function update(Request $request)
    {
        $tenantId = $this->resolveTenantId($request);

        $data = $request->validate([
            'enabled' => 'required|boolean',
            'provider' => 'required|string|in:aircall',
            'aircall_account_id' => 'nullable|string|max:64',
            'aircall_number_id' => 'nullable|string|max:64',
            'api_base_url' => 'nullable|url|max:255',
            'api_token' => 'nullable|string|max:4096',
            'webhook_secret' => 'nullable|string|max:4096',
            'clear_api_token' => 'nullable|boolean',
            'clear_webhook_secret' => 'nullable|boolean',
            'settings_json' => 'nullable|array',
        ]);

        $setting = CallSetting::query()
            ->withoutGlobalScope('tenant')
            ->firstOrNew([
                'tenant_id' => $tenantId,
                'provider' => (string) $data['provider'],
            ]);

        $setting->fill([
            'tenant_id' => $tenantId,
            'enabled' => (bool) $data['enabled'],
            'provider' => (string) $data['provider'],
            'aircall_account_id' => $data['aircall_account_id'] ?? null,
            'aircall_number_id' => $data['aircall_number_id'] ?? null,
            'api_base_url' => $data['api_base_url'] ?? 'https://api.aircall.io/v1',
            'settings_json' => $data['settings_json'] ?? [],
            'updated_by' => (int) ($request->user()?->id ?: 0) ?: null,
        ]);

        if ((bool) ($data['clear_api_token'] ?? false)) {
            $setting->api_token_enc = null;
        } elseif (!empty($data['api_token'])) {
            $setting->api_token_enc = Crypt::encryptString((string) $data['api_token']);
        }

        if ((bool) ($data['clear_webhook_secret'] ?? false)) {
            $setting->webhook_secret_enc = null;
        } elseif (!empty($data['webhook_secret'])) {
            $setting->webhook_secret_enc = Crypt::encryptString((string) $data['webhook_secret']);
        }

        $setting->save();

        return response()->json($this->serialize($setting));
    }

    private function serialize(CallSetting $setting): array
    {
        return [
            'id' => $setting->id,
            'tenant_id' => $setting->tenant_id,
            'enabled' => (bool) $setting->enabled,
            'provider' => $setting->provider,
            'aircall_account_id' => $setting->aircall_account_id,
            'aircall_number_id' => $setting->aircall_number_id,
            'api_base_url' => $setting->api_base_url,
            'settings_json' => $setting->settings_json ?? [],
            'api_token_configured' => !empty($setting->api_token_enc),
            'webhook_secret_configured' => !empty($setting->webhook_secret_enc),
            'updated_at' => optional($setting->updated_at)?->toIso8601String(),
        ];
    }
}

