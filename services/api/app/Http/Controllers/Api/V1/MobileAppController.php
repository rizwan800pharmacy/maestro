<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DeviceInstallation;
use App\Models\PlatformSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MobileAppController extends Controller
{
    public function paymentMethods(): JsonResponse
    {
        $setting = PlatformSetting::where('group', 'payments')->where('key', 'methods')->first()?->value;
        $methods = $setting['methods'] ?? [['key' => 'demo_gateway', 'label' => 'Demo payment', 'enabled' => true, 'proof_required' => false], ['key' => 'manual', 'label' => 'Bank transfer / manual confirmation', 'enabled' => true, 'proof_required' => true, 'instructions' => 'Upload the transfer receipt or enter the payment reference.']];
        return response()->json(['data' => collect($methods)->where('enabled', true)->values()]);
    }

    public function configuration(Request $request): JsonResponse
    {
        $input = $request->validate(['platform' => ['required', Rule::in(['ios', 'android'])], 'version' => ['required', 'string', 'max:32'], 'build' => ['nullable', 'string', 'max:32']]);
        $policy = PlatformSetting::where('group', 'mobile')->where('key', 'application')->first()?->value ?? [];
        $platform = $input['platform'];
        $minimum = $policy['minimum_version'][$platform] ?? '1.0.0';
        $latest = $policy['latest_version'][$platform] ?? $minimum;

        return response()->json(['data' => [
            'maintenance_mode' => (bool) ($policy['maintenance_mode'] ?? false),
            'update' => [
                'required' => version_compare($input['version'], $minimum, '<'),
                'available' => version_compare($input['version'], $latest, '<'),
                'minimum_version' => $minimum,
                'latest_version' => $latest,
                'store_url' => $policy['store_url'][$platform] ?? '',
                'message' => version_compare($input['version'], $minimum, '<') ? ($policy['force_update_message'] ?? 'Please update to continue.') : ($policy['update_message'] ?? 'An update is available.'),
            ],
            'features' => PlatformSetting::where('group', 'features')->where('key', 'flags')->first()?->value ?? [],
        ]]);
    }

    public function registerInstallation(Request $request): JsonResponse
    {
        $input = $request->validate([
            'installation_id' => ['required', 'string', 'max:191'], 'platform' => ['required', Rule::in(['ios', 'android'])],
            'push_token' => ['required', 'string', 'max:4096'], 'app_version' => ['nullable', 'string', 'max:32'],
            'build_number' => ['nullable', 'string', 'max:32'], 'locale' => ['nullable', 'string', 'max:10'],
        ]);
        $installation = DeviceInstallation::updateOrCreate(
            ['user_id' => $request->user()->id, 'installation_id' => $input['installation_id']],
            [...$input, 'token_hash' => hash('sha256', (string) $input['push_token']), 'timezone' => 'Asia/Dubai', 'last_seen_at' => now(), 'revoked_at' => null]
        );
        return response()->json(['data' => ['id' => $installation->id, 'registered' => true]]);
    }

    public function removeInstallation(Request $request, string $installationId): JsonResponse
    {
        $request->user()->deviceInstallations()->where('installation_id', $installationId)->delete();
        return response()->json(['data' => ['revoked' => true]]);
    }
}
