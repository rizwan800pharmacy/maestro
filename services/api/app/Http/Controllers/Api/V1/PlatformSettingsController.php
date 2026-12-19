<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BackupRun;
use App\Models\PlatformSetting;
use App\Services\BackupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlatformSettingsController extends Controller
{
    public function backupRuns(): JsonResponse
    {
        return response()->json(['data' => BackupRun::query()->latest()->limit(25)->get()]);
    }

    public function runBackup(Request $request, BackupService $backups): JsonResponse
    {
        $run = $backups->run($request->user()->id);

        DB::table('audit_logs')->insert([
            'actor_id' => $request->user()->id, 'organization_id' => $request->attributes->get('organization')->id,
            'action' => 'platform.backup.requested', 'resource_type' => 'backup_run', 'resource_id' => $run->public_id,
            'after' => json_encode(['status' => $run->status, 'destination' => $run->destination]), 'request_id' => $request->header('X-Request-ID'),
            'ip_address' => $request->ip(), 'created_at' => now(),
        ]);

        return response()->json(['data' => $run], $run->status === 'completed' ? 201 : 500);
    }

    public function index(): JsonResponse
    {
        $settings = PlatformSetting::query()->orderBy('group')->orderBy('key')->get()
            ->groupBy('group')->map(fn ($items) => $items->mapWithKeys(fn (PlatformSetting $setting) => [$setting->key => $setting->value]));

        return response()->json(['data' => $settings]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'backups' => ['required', 'array'],
            'backups.enabled' => ['required', 'boolean'],
            'backups.driver' => ['required', Rule::in(['local', 's3'])],
            'backups.schedule' => ['required', 'string', 'max:100'],
            'backups.retention_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'backups.local_path' => ['required_if:backups.driver,local', 'nullable', 'string', 'max:500'],
            'backups.s3' => ['required', 'array'],
            'backups.s3.bucket' => ['required_if:backups.driver,s3', 'nullable', 'string', 'max:255'],
            'backups.s3.region' => ['required_if:backups.driver,s3', 'nullable', 'string', 'max:80'],
            'backups.s3.endpoint' => ['nullable', 'url', 'max:2048'],
            'backups.s3.path_prefix' => ['required_if:backups.driver,s3', 'nullable', 'string', 'max:255'],
            'backups.s3.credential_reference' => ['required_if:backups.driver,s3', 'nullable', 'string', 'max:255'],
            'email' => ['required', 'array'],
            'email.enabled' => ['required', 'boolean'],
            'email.provider' => ['required', Rule::in(['smtp', 'ses', 'postmark', 'sendgrid'])],
            'email.from_address' => ['required', 'email'],
            'email.from_name' => ['required', 'string', 'max:120'],
            'email.credential_reference' => ['nullable', 'string', 'max:255'],
            'notification_channels' => ['required', 'array'],
            'notification_channels.*' => ['boolean'],
            'notification_providers' => ['required', 'array'],
            'notification_providers.sms' => ['required', 'array'],
            'notification_providers.sms.provider' => ['nullable', Rule::in(['twilio'])],
            'notification_providers.sms.credential_reference' => ['nullable', 'string', 'max:255'],
            'payment_methods' => ['sometimes', 'array'],
            'payment_methods.methods' => ['required_with:payment_methods', 'array'],
            'payment_methods.methods.*.key' => ['required_with:payment_methods', 'string', 'max:40'],
            'payment_methods.methods.*.label' => ['required_with:payment_methods', 'string', 'max:120'],
            'payment_methods.methods.*.enabled' => ['required_with:payment_methods', 'boolean'],
            'payment_methods.methods.*.proof_required' => ['sometimes', 'boolean'],
            'payment_methods.methods.*.instructions' => ['nullable', 'string', 'max:1000'],
            'integrations' => ['sometimes', 'array'],
            'integrations.whatsapp_panel_url' => ['nullable', 'url', 'max:2048'],
            'integrations.whatsapp_business_phone' => ['nullable', 'string', 'max:40'],
            'integrations.public_app_url' => ['nullable', 'url', 'max:2048'],
            'features' => ['required', 'array'],
            'features.demo_mode' => ['required', 'boolean'],
            'features.*' => ['boolean'],
            'authentication' => ['required', 'array'],
            'authentication.web' => ['required', 'array'],
            'authentication.mobile' => ['required', 'array'],
            'authentication.*.password_login' => ['required', 'boolean'],
            'authentication.*.password_signup' => ['required', 'boolean'],
            'authentication.*.otp_login' => ['required', 'boolean'],
            'authentication.*.otp_signup' => ['required', 'boolean'],
            'authentication.*.otp_email' => ['required', 'boolean'],
            'authentication.*.otp_phone' => ['required', 'boolean'],
            'mobile_app' => ['sometimes', 'array'],
            'mobile_app.maintenance_mode' => ['required_with:mobile_app', 'boolean'],
            'mobile_app.minimum_version.ios' => ['required_with:mobile_app', 'string', 'max:32'],
            'mobile_app.minimum_version.android' => ['required_with:mobile_app', 'string', 'max:32'],
            'mobile_app.latest_version.ios' => ['required_with:mobile_app', 'string', 'max:32'],
            'mobile_app.latest_version.android' => ['required_with:mobile_app', 'string', 'max:32'],
            'mobile_app.store_url.ios' => ['nullable', 'url', 'max:2048'],
            'mobile_app.store_url.android' => ['nullable', 'url', 'max:2048'],
            'mobile_app.update_message' => ['required_with:mobile_app', 'string', 'max:500'],
            'mobile_app.force_update_message' => ['required_with:mobile_app', 'string', 'max:500'],
        ]);
        foreach (['web', 'mobile'] as $client) {
            $policy = $validated['authentication'][$client];
            if (! $policy['password_login'] && ! $policy['otp_login']) {
                throw ValidationException::withMessages(["authentication.{$client}" => ['Enable at least one customer login method.']]);
            }
            if (! $policy['password_signup'] && ! $policy['otp_signup']) {
                throw ValidationException::withMessages(["authentication.{$client}" => ['Enable at least one customer signup method.']]);
            }
            if (($policy['otp_login'] || $policy['otp_signup']) && ! $policy['otp_email'] && ! $policy['otp_phone']) {
                throw ValidationException::withMessages(["authentication.{$client}" => ['Enable email or mobile for OTP authentication.']]);
            }
        }
        if (! $validated['features']['demo_mode']) {
            $otpEmail = collect($validated['authentication'])->contains(fn (array $policy) => ($policy['otp_login'] || $policy['otp_signup']) && $policy['otp_email']);
            $otpPhone = collect($validated['authentication'])->contains(fn (array $policy) => ($policy['otp_login'] || $policy['otp_signup']) && $policy['otp_phone']);
            if ($otpEmail && (! ($validated['notification_channels']['email'] ?? false) || ! $validated['email']['enabled'])) {
                throw ValidationException::withMessages(['notification_channels.email' => ['Enable email delivery before turning off demo mode while email OTP is available.']]);
            }
            if ($otpPhone && (! ($validated['notification_channels']['sms'] ?? false) || ($validated['notification_providers']['sms']['provider'] ?? null) !== 'twilio' || empty($validated['notification_providers']['sms']['credential_reference']))) {
                throw ValidationException::withMessages(['notification_channels.sms' => ['Enable SMS with the Twilio credential reference before turning off demo mode while mobile OTP is available.']]);
            }
        }

        DB::transaction(function () use ($request, $validated): void {
            $mapping = [
                ['backups', 'configuration', $validated['backups']],
                ['email', 'configuration', $validated['email']],
                ['notifications', 'channels', $validated['notification_channels']],
                ['notifications', 'providers', $validated['notification_providers']],
                ['features', 'flags', $validated['features']],
                ['authentication', 'clients', $validated['authentication']],
            ];
            if (isset($validated['mobile_app'])) {
                $mapping[] = ['mobile', 'application', $validated['mobile_app']];
            }
            if (isset($validated['payment_methods'])) {
                $mapping[] = ['payments', 'methods', $validated['payment_methods']];
            }
            if (isset($validated['integrations'])) {
                $mapping[] = ['integrations', 'channels', $validated['integrations']];
            }
            foreach ($mapping as [$group, $key, $value]) {
                PlatformSetting::updateOrCreate(['group' => $group, 'key' => $key], ['value' => $value, 'updated_by' => $request->user()->id]);
            }
            DB::table('audit_logs')->insert([
                'actor_id' => $request->user()->id, 'organization_id' => $request->attributes->get('organization')->id,
                'action' => 'platform.settings.updated', 'resource_type' => 'platform_settings', 'resource_id' => 'global',
                'after' => json_encode(['groups' => array_column($mapping, 0)]), 'request_id' => $request->header('X-Request-ID'),
                'ip_address' => $request->ip(), 'created_at' => now(),
            ]);
        });

        return $this->index();
    }
}
