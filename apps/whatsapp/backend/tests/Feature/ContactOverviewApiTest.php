<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\CrmActivity;
use App\Models\CrmLead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContactOverviewApiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }

    public function test_contact_overview_returns_linked_crm_summary(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeature('CRM_CONTACTS', true, 'tenant-contact-overview-a');
        Sanctum::actingAs($user);

        $stageId = DB::table('crm_lead_stages')->insertGetId([
            'tenant_id' => $tenantId,
            'name' => 'New',
            'position' => 1,
            'is_won' => 0,
            'is_lost' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971500000111',
            'phone_e164' => '+971500000111',
            'name' => 'Overview',
            'lastname' => 'Customer',
            'locale' => 'en',
        ]);

        $lead = CrmLead::query()->create([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'title' => 'Priority Lead',
            'stage_id' => $stageId,
            'status' => 'open',
            'currency' => 'AED',
        ]);

        CrmActivity::query()->create([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'lead_id' => $lead->id,
            'type' => 'follow_up',
            'title' => 'Call customer',
            'due_at' => now()->addHour(),
            'assigned_user_id' => $user->id,
            'status' => 'open',
            'created_by' => $user->id,
        ]);

        DB::table('crm_timeline_events')->insert([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'type' => 'note_added',
            'payload_json' => json_encode(['note' => 'Initial note']),
            'occurred_at' => now(),
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->getJson("/api/crm/contacts/{$contact->id}/overview")
            ->assertOk();

        $response->assertJsonPath('contact.id', $contact->id);
        $response->assertJsonPath('active_lead.id', $lead->id);
        $response->assertJsonPath('pending_activities.0.title', 'Call customer');
        $response->assertJsonPath('recent_timeline.0.type', 'note_added');
    }

    public function test_contact_overview_is_tenant_isolated(): void
    {
        [$tenantA, $userA] = $this->seedTenantUserWithFeature('CRM_CONTACTS', true, 'tenant-contact-overview-b');
        [$tenantB] = $this->seedTenantUserWithFeature('CRM_CONTACTS', true, 'tenant-contact-overview-c');
        Sanctum::actingAs($userA);

        $contactA = Contact::query()->create([
            'tenant_id' => $tenantA,
            'wa_id' => '971500000221',
            'phone_e164' => '+971500000221',
            'name' => 'Tenant A',
            'locale' => 'en',
        ]);

        $contactBId = DB::table('contacts')->insertGetId([
            'tenant_id' => $tenantB,
            'wa_id' => '971500000222',
            'phone_e164' => '+971500000222',
            'name' => 'Tenant B',
            'locale' => 'en',
            'blocked' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->getJson("/api/crm/contacts/{$contactA->id}/overview")->assertOk();
        $this->getJson("/api/crm/contacts/{$contactBId}/overview")->assertStatus(404);
    }

    public function test_crm_contact_timeline_alias_returns_events(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeature('CRM_TIMELINE', true, 'tenant-contact-timeline-a');
        Sanctum::actingAs($user);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971500000331',
            'phone_e164' => '+971500000331',
            'name' => 'Timeline Alias',
            'locale' => 'en',
        ]);

        DB::table('crm_timeline_events')->insert([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'type' => 'lead_created',
            'payload_json' => json_encode(['lead_id' => 1]),
            'occurred_at' => now(),
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->getJson("/api/crm/contacts/{$contact->id}/timeline")
            ->assertOk()
            ->assertJsonPath('data.0.type', 'lead_created');
    }

    public function test_crm_contact_orders_returns_safe_empty_when_source_unavailable(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeature('CRM_CONTACTS', true, 'tenant-contact-orders-a');
        Sanctum::actingAs($user);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971500000441',
            'phone_e164' => '+971500000441',
            'name' => 'Orders Contact',
            'locale' => 'en',
        ]);

        $response = $this->getJson("/api/crm/contacts/{$contact->id}/orders")
            ->assertOk();

        $this->assertIsArray($response->json('data'));
        $this->assertNotNull($response->json('meta.source'));
    }

    public function test_contact_overview_is_blocked_when_contacts_feature_disabled(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeature('CRM_CONTACTS', false, 'tenant-contact-overview-disabled');
        Sanctum::actingAs($user);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971500000551',
            'phone_e164' => '+971500000551',
            'name' => 'Feature Off',
            'locale' => 'en',
        ]);

        $this->getJson("/api/crm/contacts/{$contact->id}/overview")
            ->assertStatus(403)
            ->assertJsonPath('feature_key', 'CRM_CONTACTS');
    }

    public function test_crm_contact_timeline_alias_is_blocked_when_timeline_feature_disabled(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeature('CRM_TIMELINE', false, 'tenant-contact-timeline-disabled');
        Sanctum::actingAs($user);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971500000661',
            'phone_e164' => '+971500000661',
            'name' => 'Timeline Off',
            'locale' => 'en',
        ]);

        $this->getJson("/api/crm/contacts/{$contact->id}/timeline")
            ->assertStatus(403)
            ->assertJsonPath('feature_key', 'CRM_TIMELINE');
    }

    public function test_crm_contact_orders_is_blocked_when_contacts_feature_disabled(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeature('CRM_CONTACTS', false, 'tenant-contact-orders-disabled');
        Sanctum::actingAs($user);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971500000771',
            'phone_e164' => '+971500000771',
            'name' => 'Orders Off',
            'locale' => 'en',
        ]);

        $this->getJson("/api/crm/contacts/{$contact->id}/orders")
            ->assertStatus(403)
            ->assertJsonPath('feature_key', 'CRM_CONTACTS');
    }

    private function seedTenantUserWithFeature(string $featureKey, bool $enabled, string $slug): array
    {
        $tenantId = DB::table('saas_tenants')->insertGetId([
            'slug' => $slug . '-' . bin2hex(random_bytes(2)),
            'name' => ucfirst($slug),
            'status' => 'active',
            'timezone' => 'Asia/Dubai',
            'locale' => 'en',
            'is_default' => 0,
            'db_mode' => 'shared',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $planId = DB::table('saas_plans')->insertGetId([
            'code' => $slug . '-' . bin2hex(random_bytes(2)),
            'name' => ucfirst($slug) . ' Plan',
            'price_monthly' => 0,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('saas_plan_features')->insert([
            'plan_id' => $planId,
            'feature_key' => $featureKey,
            'enabled' => $enabled ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('saas_tenant_subscriptions')->insert([
            'tenant_id' => $tenantId,
            'plan_id' => $planId,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenantId,
            'is_admin' => 1,
        ]);

        return [$tenantId, $user];
    }
}
