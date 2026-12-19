<?php

namespace Tests\Feature;

use App\Models\CustomerRequirement;
use App\Models\Organization;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_version_templates_and_dispatch_an_in_app_notification_once(): void
    {
        $admin = User::factory()->create();
        $platform = Organization::create(['name' => 'Platform', 'type' => 'platform', 'status' => 'active']);
        $platform->memberships()->create(['user_id' => $admin->id, 'role_key' => 'platform_admin', 'status' => 'active']);
        $customerUser = User::factory()->create(['locale' => 'en']);
        $customer = Organization::create(['name' => 'Customer', 'type' => 'customer', 'status' => 'active']);
        $customer->memberships()->create(['user_id' => $customerUser->id, 'role_key' => 'customer_owner', 'status' => 'active']);
        $requirement = CustomerRequirement::create(['customer_organization_id' => $customer->id, 'reference' => 'REQ-NOTIFY-1', 'title' => 'Space', 'emirate' => 'Dubai', 'storage_type' => 'ambient', 'required_capacity_sqm' => 100, 'status' => 'submitted']);
        PlatformSetting::query()->where('group', 'email')->where('key', 'configuration')->update(['value' => ['enabled' => false, 'provider' => 'smtp', 'from_address' => 'no-reply@logisti.test', 'from_name' => 'LOGISTI']]);
        DB::table('event_outbox')->insert(['id' => (string) str()->ulid(), 'event_name' => 'requirement.status.updated', 'aggregate_type' => 'customer_requirement', 'aggregate_id' => $requirement->public_id, 'payload' => json_encode(['reference' => $requirement->reference, 'status' => 'submitted']), 'deduplication_key' => 'notification-test', 'occurred_at' => now(), 'available_at' => now()]);
        $headers = ['Authorization' => 'Bearer '.$admin->createToken('test')->plainTextToken, 'X-Organization-ID' => $platform->public_id];

        $this->postJson('/api/v1/admin/notifications/templates', ['key' => 'requirement.status.updated', 'channel' => 'in_app', 'locale' => 'en', 'status' => 'published', 'subject' => 'Requirement {{reference}}', 'body' => 'Status is now {{status}}.'], $headers)->assertCreated()->assertJsonPath('data.version', 1);
        $rule = $this->postJson('/api/v1/admin/notifications/rules', ['event_name' => 'requirement.status.updated', 'name' => 'Requirement status changed', 'template_key' => 'requirement.status.updated', 'channels' => ['in_app'], 'recipient_scope' => 'customer', 'enabled' => true], $headers)->assertCreated()->assertJsonPath('data.channels.0', 'in_app');
        $this->putJson('/api/v1/admin/notifications/rules/'.$rule->json('data.public_id'), ['event_name' => 'requirement.status.updated', 'name' => 'Customer requirement status changed', 'template_key' => 'requirement.status.updated', 'channels' => ['email', 'in_app'], 'recipient_scope' => 'customer', 'enabled' => true], $headers)->assertOk()->assertJsonPath('data.name', 'Customer requirement status changed');
        PlatformSetting::query()->where('group', 'notifications')->where('key', 'channels')->update(['value' => ['email' => false, 'sms' => false, 'whatsapp' => false, 'push' => false, 'in_app' => true]]);
        $this->postJson('/api/v1/admin/notifications/dispatch', [], $headers)->assertOk()->assertJsonPath('data.deliveries', 1);
        $this->postJson('/api/v1/admin/notifications/dispatch', [], $headers)->assertOk()->assertJsonPath('data.deliveries', 0);

        $this->assertDatabaseHas('in_app_notifications', ['user_id' => $customerUser->id, 'title' => 'Requirement REQ-NOTIFY-1', 'body' => 'Status is now submitted.']);
        $this->assertDatabaseHas('notification_deliveries', ['user_id' => $customerUser->id, 'channel' => 'in_app', 'status' => 'delivered']);
    }
}
