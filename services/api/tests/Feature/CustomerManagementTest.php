<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_mobile_falls_back_to_primary_owner_phone(): void
    {
        $admin = User::factory()->create();
        $platform = Organization::create(['name' => 'Platform', 'type' => 'platform', 'status' => 'active']);
        $platform->memberships()->create(['user_id' => $admin->id, 'role_key' => 'platform_admin', 'status' => 'active']);
        $customer = Organization::create(['name' => 'Phone customer', 'type' => 'customer', 'status' => 'active', 'settings' => ['contact_phone' => '']]);
        $owner = User::factory()->create(['phone' => '+971545805303']);
        $customer->memberships()->create(['user_id' => $owner->id, 'role_key' => 'customer_owner', 'status' => 'active']);
        $headers = ['Authorization' => 'Bearer '.$admin->createToken('test')->plainTextToken, 'X-Organization-ID' => $platform->public_id];
        $this->getJson('/api/v1/admin/customers?search=Phone', $headers)->assertOk()->assertJsonPath('data.0.contact_phone', '+971545805303');
        $this->getJson('/api/v1/admin/customers/'.$customer->public_id, $headers)->assertOk()->assertJsonPath('data.contact_phone', '+971545805303');
        $customer->update(['settings' => ['contact_phone' => '+971501112222']]);
        $this->getJson('/api/v1/admin/customers/'.$customer->public_id, $headers)->assertOk()->assertJsonPath('data.contact_phone', '+971501112222');
    }

    public function test_clear_whatsapp_requires_confirmation_and_only_removes_matching_whatsapp_leads(): void
    {
        config()->set('services.support.api_url', 'http://support-test');
        config()->set('services.support.integration_token', 'test-token');
        \Illuminate\Support\Facades\Http::fake(['support-test/*' => \Illuminate\Support\Facades\Http::response(['data' => ['tenant_id' => 1, 'conversation_ids' => [42], 'conversations' => 1, 'messages' => 2, 'pipeline_leads' => 1]])]);
        $admin = User::factory()->create();
        $platform = Organization::create(['name' => 'Platform', 'type' => 'platform', 'status' => 'active']);
        $platform->memberships()->create(['user_id' => $admin->id, 'role_key' => 'platform_admin', 'status' => 'active']);
        $customer = Organization::create(['name' => 'Customer', 'type' => 'customer', 'status' => 'active']);
        $owner = User::factory()->create(['phone' => '+971545805303']);
        $customer->memberships()->create(['user_id' => $owner->id, 'role_key' => 'customer_owner', 'status' => 'active']);
        $form = \App\Models\MarketingForm::create(['name' => 'WhatsApp','slug' => 'whatsapp-inbound','status' => 'published','current_version' => 1,'created_by' => $admin->id]);
        $website = \App\Models\MarketingForm::create(['name' => 'Website','slug' => 'website','status' => 'published','current_version' => 1,'created_by' => $admin->id]);
        $version = $form->versions()->create(['version' => 1, 'fields' => [], 'consent_text' => 'Consent', 'success_message' => 'Thanks', 'created_by' => $admin->id]);
        $webVersion = $website->versions()->create(['version' => 1, 'fields' => [], 'consent_text' => 'Consent', 'success_message' => 'Thanks', 'created_by' => $admin->id]);
        $base = ['status' => 'new', 'name' => 'Test', 'ip_hash' => str_repeat('a',64)];
        $chat = \App\Models\CrmLead::create($base + ['marketing_form_id' => $form->id, 'marketing_form_version_id' => $version->id, 'phone' => '+971 54 580 5303']);
        $other = \App\Models\CrmLead::create($base + ['marketing_form_id' => $form->id, 'marketing_form_version_id' => $version->id, 'phone' => '+971500000000']);
        $web = \App\Models\CrmLead::create($base + ['marketing_form_id' => $website->id, 'marketing_form_version_id' => $webVersion->id, 'phone' => '+971545805303']);
        $headers = ['Authorization' => 'Bearer '.$admin->createToken('test')->plainTextToken, 'X-Organization-ID' => $platform->public_id];
        $path = '/api/v1/admin/customers/'.$customer->public_id.'/clear-whatsapp';
        $this->postJson($path, ['phone' => '+971545805303'], $headers)->assertUnprocessable();
        $this->postJson($path, ['phone' => '+971500000000','confirmed' => true], $headers)->assertUnprocessable();
        \Illuminate\Support\Facades\Http::assertNothingSent();
        $this->postJson($path, ['phone' => '+971545805303','confirmed' => true], $headers)->assertOk()->assertJsonPath('data.whatsapp_leads', 1);
        $this->assertDatabaseMissing('crm_leads', ['id' => $chat->id]);
        $this->assertDatabaseHas('crm_leads', ['id' => $other->id]);
        $this->assertDatabaseHas('crm_leads', ['id' => $web->id]);
        $this->assertDatabaseHas('organizations', ['id' => $customer->id]);
    }

    public function test_platform_admin_creates_lists_and_activates_customer(): void
    {
        $admin = User::factory()->create();
        $platform = Organization::create(['name' => 'Platform', 'type' => 'platform', 'status' => 'active']);
        $platform->memberships()->create(['user_id' => $admin->id, 'role_key' => 'platform_admin', 'status' => 'active']);
        $headers = ['Authorization' => 'Bearer '.$admin->createToken('test')->plainTextToken, 'X-Organization-ID' => $platform->public_id];

        $created = $this->postJson('/api/v1/admin/customers', ['company_name' => 'Gulf Trading LLC', 'contact_name' => 'Sam Ahmed', 'contact_email' => 'sam@gulf.test', 'contact_phone' => '+971501112222'], $headers)
            ->assertCreated()->assertJsonPath('data.status', 'pending')->assertJsonPath('meta.invitation_required', true);
        $id = $created->json('data.id');

        $this->getJson('/api/v1/admin/customers?search=Gulf', $headers)->assertOk()->assertJsonCount(1, 'data');
        $this->patchJson("/api/v1/admin/customers/{$id}/status", ['status' => 'active'], $headers)->assertOk()->assertJsonPath('data.status', 'active');
        $this->assertDatabaseHas('audit_logs', ['action' => 'customer.status.updated', 'resource_id' => $id]);
    }
}
