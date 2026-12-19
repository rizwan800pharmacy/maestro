<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlatformSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_read_and_update_settings(): void
    {
        [$user, $organization] = $this->platformAdmin();
        Sanctum::actingAs($user);

        $this->withHeader('X-Organization-ID', $organization->public_id)
            ->getJson('/api/v1/admin/settings')
            ->assertOk()
            ->assertJsonPath('data.backups.configuration.driver', 'local');

        $payload = $this->settingsPayload();
        $payload['backups']['driver'] = 's3';
        $payload['backups']['s3'] = [
            'bucket' => 'logisti-backups', 'region' => 'me-central-1', 'endpoint' => null,
            'path_prefix' => 'production', 'credential_reference' => 'vault:backups/s3',
        ];

        $this->withHeader('X-Organization-ID', $organization->public_id)
            ->putJson('/api/v1/admin/settings', $payload)
            ->assertOk()
            ->assertJsonPath('data.backups.configuration.s3.bucket', 'logisti-backups');

        $this->assertDatabaseHas('audit_logs', ['action' => 'platform.settings.updated']);
    }

    public function test_s3_backup_requires_bucket_region_path_and_credential_reference(): void
    {
        [$user, $organization] = $this->platformAdmin();
        Sanctum::actingAs($user);
        $payload = $this->settingsPayload();
        $payload['backups']['driver'] = 's3';
        $payload['backups']['s3'] = ['bucket' => null, 'region' => null, 'endpoint' => null, 'path_prefix' => null, 'credential_reference' => null];

        $this->withHeader('X-Organization-ID', $organization->public_id)
            ->putJson('/api/v1/admin/settings', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['backups.s3.bucket', 'backups.s3.region', 'backups.s3.path_prefix', 'backups.s3.credential_reference']);
    }

    public function test_live_otp_mode_requires_delivery_for_every_enabled_otp_channel(): void
    {
        [$user, $organization] = $this->platformAdmin();
        Sanctum::actingAs($user);
        $payload = $this->settingsPayload();
        $payload['features']['demo_mode'] = false;

        $this->withHeader('X-Organization-ID', $organization->public_id)
            ->putJson('/api/v1/admin/settings', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('notification_channels.sms');

        $payload['notification_channels']['sms'] = true;
        $payload['notification_providers']['sms'] = ['provider' => 'twilio', 'credential_reference' => 'env:TWILIO_*'];
        $this->withHeader('X-Organization-ID', $organization->public_id)
            ->putJson('/api/v1/admin/settings', $payload)
            ->assertOk()
            ->assertJsonPath('data.features.flags.demo_mode', false);
    }

    private function platformAdmin(): array
    {
        $user = User::factory()->create();
        $organization = Organization::create(['name' => 'LOGISTI Platform', 'type' => 'platform', 'status' => 'active']);
        $organization->memberships()->create(['user_id' => $user->id, 'role_key' => 'platform_admin', 'status' => 'active']);

        return [$user, $organization];
    }

    private function settingsPayload(): array
    {
        return [
            'backups' => ['enabled' => true, 'driver' => 'local', 'schedule' => '0 2 * * *', 'retention_days' => 30, 'local_path' => 'storage/app/backups', 's3' => ['bucket' => null, 'region' => null, 'endpoint' => null, 'path_prefix' => null, 'credential_reference' => null]],
            'email' => ['enabled' => true, 'provider' => 'smtp', 'from_address' => 'no-reply@logisti.ae', 'from_name' => 'LOGISTI', 'credential_reference' => 'env:MAIL_*'],
            'notification_channels' => ['email' => true, 'sms' => false, 'whatsapp' => false, 'push' => false, 'in_app' => true],
            'notification_providers' => ['sms' => ['provider' => null, 'credential_reference' => null], 'whatsapp' => ['provider' => 'meta_cloud', 'credential_reference' => null], 'push' => ['provider' => 'fcm_apns', 'credential_reference' => null]],
            'features' => ['demo_mode' => true, 'cms' => true, 'bookings' => false, 'payments' => false, 'supplier_portal' => false, 'mobile_push' => false, 'social_publishing' => false],
            'authentication' => [
                'web' => ['password_login' => false, 'password_signup' => false, 'otp_login' => true, 'otp_signup' => true, 'otp_email' => true, 'otp_phone' => true],
                'mobile' => ['password_login' => true, 'password_signup' => true, 'otp_login' => false, 'otp_signup' => false, 'otp_email' => false, 'otp_phone' => false],
            ],
        ];
    }
}
