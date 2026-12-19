<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\CrmLead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LeadsPipelineApiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }

    public function test_stage_move_logs_history_row(): void
    {
        [$tenantId, $admin] = $this->seedTenantUserWithFeatures(
            ['CRM_LEADS' => true, 'CRM_PIPELINE' => true, 'CRM_SOURCES' => true],
            'tenant-leads-a',
            true
        );
        Sanctum::actingAs($admin);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971500111111',
            'phone_e164' => '+971500111111',
            'name' => 'Lead Contact',
            'locale' => 'en',
        ]);

        $newStageId = DB::table('crm_lead_stages')->where('tenant_id', $tenantId)->where('name', 'New')->value('id');
        $wonStageId = DB::table('crm_lead_stages')->where('tenant_id', $tenantId)->where('name', 'Won')->value('id');

        $lead = CrmLead::query()->create([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'title' => 'Enterprise Deal',
            'stage_id' => $newStageId,
            'status' => 'open',
            'currency' => 'AED',
        ]);

        $this->postJson("/api/leads/{$lead->id}/move-stage", [
            'to_stage_id' => $wonStageId,
            'reason' => 'Approved by customer',
        ])->assertOk()->assertJsonPath('data.status', 'won');

        $this->assertDatabaseHas('crm_lead_stage_history', [
            'tenant_id' => $tenantId,
            'lead_id' => $lead->id,
            'from_stage_id' => $newStageId,
            'to_stage_id' => $wonStageId,
            'changed_by' => $admin->id,
            'reason' => 'Approved by customer',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'crm.lead.stage_changed',
            'actor_type' => 'user',
            'actor_id' => $admin->id,
        ]);
    }

    public function test_leads_index_is_tenant_isolated(): void
    {
        [$tenantA, $userA] = $this->seedTenantUserWithFeatures(
            ['CRM_LEADS' => true],
            'tenant-leads-b'
        );
        [$tenantB] = $this->seedTenantUserWithFeatures(
            ['CRM_LEADS' => true],
            'tenant-leads-c'
        );
        Sanctum::actingAs($userA);

        $stageAId = DB::table('crm_lead_stages')->where('tenant_id', $tenantA)->where('name', 'New')->value('id');

        $contactA = Contact::query()->create([
            'tenant_id' => $tenantA,
            'wa_id' => '971500211111',
            'phone_e164' => '+971500211111',
            'name' => 'Tenant A Lead',
            'locale' => 'en',
        ]);

        $contactB = Contact::query()->create([
            'tenant_id' => $tenantB,
            'wa_id' => '971500222222',
            'phone_e164' => '+971500222222',
            'name' => 'Tenant B Lead',
            'locale' => 'en',
        ]);

        CrmLead::query()->create([
            'tenant_id' => $tenantA,
            'contact_id' => $contactA->id,
            'title' => 'A Lead',
            'stage_id' => $stageAId,
            'status' => 'open',
            'currency' => 'AED',
        ]);

        // B-tenant records are created bypassing model scope to avoid tenant context switching in this test.
        $stageBId = DB::table('crm_lead_stages')->where('tenant_id', $tenantB)->where('name', 'New')->value('id');
        DB::table('crm_leads')->insert([
            'tenant_id' => $tenantB,
            'contact_id' => $contactB->id,
            'title' => 'B Lead',
            'stage_id' => $stageBId,
            'status' => 'open',
            'currency' => 'AED',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->getJson('/api/leads')->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('A Lead', $response->json('data.0.title'));
    }

    public function test_feature_gate_blocks_leads_api_when_disabled(): void
    {
        [, $user] = $this->seedTenantUserWithFeatures(
            ['CRM_LEADS' => false],
            'tenant-leads-d'
        );
        Sanctum::actingAs($user);

        $this->getJson('/api/leads')
            ->assertStatus(403)
            ->assertJsonPath('feature_key', 'CRM_LEADS');
    }

    public function test_link_lead_creates_new_lead_for_conversation_contact_when_missing(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeatures(
            ['CRM_LEADS' => true, 'CRM_TIMELINE' => true],
            'tenant-leads-link-a'
        );
        Sanctum::actingAs($user);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971500311111',
            'phone_e164' => '+971500311111',
            'name' => 'Link',
            'lastname' => 'Target',
            'locale' => 'en',
        ]);

        $conversationId = DB::table('conversations')->insertGetId([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'status' => 'open',
            'priority' => 'normal',
            'unread_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson("/api/crm/conversations/{$conversationId}/link-lead")
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('created', true);

        $leadId = (int) $response->json('data.id');
        $this->assertGreaterThan(0, $leadId);

        $this->assertDatabaseHas('crm_leads', [
            'id' => $leadId,
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'status' => 'open',
        ]);

        $this->assertDatabaseHas('crm_timeline_events', [
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'type' => 'lead_linked',
        ]);

        $this->assertDatabaseHas('crm_timeline_events', [
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'type' => 'lead_created_from_conversation',
        ]);
    }

    public function test_link_lead_reuses_existing_open_lead(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeatures(
            ['CRM_LEADS' => true, 'CRM_TIMELINE' => true],
            'tenant-leads-link-b'
        );
        Sanctum::actingAs($user);

        $stageId = DB::table('crm_lead_stages')->where('tenant_id', $tenantId)->where('name', 'New')->value('id');
        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971500322222',
            'phone_e164' => '+971500322222',
            'name' => 'Reuse',
            'lastname' => 'Lead',
            'locale' => 'en',
        ]);

        $existingLead = CrmLead::query()->create([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'title' => 'Existing Open Lead',
            'stage_id' => $stageId,
            'status' => 'open',
            'currency' => 'AED',
        ]);

        $conversationId = DB::table('conversations')->insertGetId([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'status' => 'open',
            'priority' => 'normal',
            'unread_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson("/api/crm/conversations/{$conversationId}/link-lead")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('created', false)
            ->assertJsonPath('data.id', $existingLead->id);
    }

    public function test_pipeline_metrics_are_tenant_isolated(): void
    {
        [$tenantA, $userA] = $this->seedTenantUserWithFeatures(
            ['CRM_LEADS' => true, 'CRM_PIPELINE' => true, 'CRM_TIMELINE' => true, 'CRM_ACTIVITIES' => true],
            'tenant-leads-metrics-a'
        );
        [$tenantB] = $this->seedTenantUserWithFeatures(
            ['CRM_LEADS' => true, 'CRM_PIPELINE' => true, 'CRM_TIMELINE' => true, 'CRM_ACTIVITIES' => true],
            'tenant-leads-metrics-b'
        );
        Sanctum::actingAs($userA);

        $stageAId = DB::table('crm_lead_stages')->where('tenant_id', $tenantA)->where('name', 'New')->value('id');
        $stageBId = DB::table('crm_lead_stages')->where('tenant_id', $tenantB)->where('name', 'New')->value('id');

        $contactA = Contact::query()->create([
            'tenant_id' => $tenantA,
            'wa_id' => '971500411111',
            'phone_e164' => '+971500411111',
            'name' => 'Metrics A',
            'locale' => 'en',
        ]);

        $contactBId = DB::table('contacts')->insertGetId([
            'tenant_id' => $tenantB,
            'wa_id' => '971500422222',
            'phone_e164' => '+971500422222',
            'name' => 'Metrics B',
            'locale' => 'en',
            'blocked' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $leadA = CrmLead::query()->create([
            'tenant_id' => $tenantA,
            'contact_id' => $contactA->id,
            'title' => 'Metrics Lead A',
            'stage_id' => $stageAId,
            'status' => 'open',
            'currency' => 'AED',
        ]);

        DB::table('crm_leads')->insert([
            'tenant_id' => $tenantB,
            'contact_id' => $contactBId,
            'title' => 'Metrics Lead B',
            'stage_id' => $stageBId,
            'status' => 'open',
            'currency' => 'AED',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Tenant A metrics
        DB::table('conversations')->insert([
            'tenant_id' => $tenantA,
            'contact_id' => $contactA->id,
            'status' => 'open',
            'priority' => 'normal',
            'unread_count' => 0,
            'last_message_at' => now()->subMinutes(5),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('crm_activities')->insert([
            'tenant_id' => $tenantA,
            'contact_id' => $contactA->id,
            'lead_id' => $leadA->id,
            'type' => 'follow_up',
            'title' => 'A due task',
            'due_at' => now()->addHour(),
            'assigned_user_id' => $userA->id,
            'status' => 'open',
            'created_by' => $userA->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('crm_timeline_events')->insert([
            'tenant_id' => $tenantA,
            'contact_id' => $contactA->id,
            'type' => 'order_created',
            'payload_json' => json_encode(['order_no' => 'A-1001']),
            'occurred_at' => now(),
            'created_by' => $userA->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Tenant B noise data (must not leak)
        DB::table('crm_timeline_events')->insert([
            'tenant_id' => $tenantB,
            'contact_id' => $contactBId,
            'type' => 'order_created',
            'payload_json' => json_encode(['order_no' => 'B-1001']),
            'occurred_at' => now(),
            'created_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->getJson('/api/pipeline')->assertOk();
        $allLeads = collect($response->json('data'))->flatMap(fn ($stage) => $stage['leads'] ?? []);
        $leadPayload = $allLeads->firstWhere('id', $leadA->id);

        $this->assertNotNull($leadPayload);
        $this->assertSame('Metrics Lead A', $leadPayload['title']);
        $this->assertNotNull($leadPayload['last_message_at']);
        $this->assertNotNull($leadPayload['next_activity_due_at']);
        $this->assertSame(1, (int) ($leadPayload['order_count'] ?? 0));
    }

    public function test_stage_move_to_open_stage_creates_follow_up_activity(): void
    {
        config()->set('crm.stage_move_activity.enabled', true);
        config()->set('crm.stage_move_activity.default_due_hours', 8);

        [$tenantId, $admin] = $this->seedTenantUserWithFeatures(
            ['CRM_LEADS' => true, 'CRM_PIPELINE' => true, 'CRM_SOURCES' => true],
            'tenant-leads-stage-task',
            true
        );
        Sanctum::actingAs($admin);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971500544444',
            'phone_e164' => '+971500544444',
            'name' => 'Stage Activity',
            'locale' => 'en',
        ]);

        $newStageId = DB::table('crm_lead_stages')->where('tenant_id', $tenantId)->where('name', 'New')->value('id');
        $contactedStageId = DB::table('crm_lead_stages')->where('tenant_id', $tenantId)->where('name', 'Contacted')->value('id');

        $lead = CrmLead::query()->create([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'title' => 'Needs Follow Up',
            'stage_id' => $newStageId,
            'status' => 'open',
            'owner_user_id' => $admin->id,
            'currency' => 'AED',
        ]);

        $this->postJson("/api/leads/{$lead->id}/move-stage", [
            'to_stage_id' => $contactedStageId,
            'reason' => 'Reached customer',
        ])->assertOk();

        $this->assertDatabaseHas('crm_activities', [
            'tenant_id' => $tenantId,
            'lead_id' => $lead->id,
            'contact_id' => $contact->id,
            'type' => 'follow_up',
            'status' => 'open',
            'assigned_user_id' => $admin->id,
        ]);
    }

    public function test_link_lead_is_blocked_when_leads_feature_disabled(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeatures(
            ['CRM_LEADS' => false, 'CRM_TIMELINE' => true],
            'tenant-leads-link-disabled'
        );
        Sanctum::actingAs($user);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971500433333',
            'phone_e164' => '+971500433333',
            'name' => 'Disabled Link',
            'locale' => 'en',
        ]);

        $conversationId = DB::table('conversations')->insertGetId([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'status' => 'open',
            'priority' => 'normal',
            'unread_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson("/api/crm/conversations/{$conversationId}/link-lead")
            ->assertStatus(403)
            ->assertJsonPath('feature_key', 'CRM_LEADS');
    }

    private function seedTenantUserWithFeatures(array $features, string $slug, bool $isAdmin = false): array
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

        foreach ($features as $featureKey => $enabled) {
            DB::table('saas_plan_features')->insert([
                'plan_id' => $planId,
                'feature_key' => $featureKey,
                'enabled' => $enabled ? 1 : 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('saas_tenant_subscriptions')->insert([
            'tenant_id' => $tenantId,
            'plan_id' => $planId,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([
            ['name' => 'New', 'position' => 1, 'is_won' => 0, 'is_lost' => 0],
            ['name' => 'Contacted', 'position' => 2, 'is_won' => 0, 'is_lost' => 0],
            ['name' => 'Qualified', 'position' => 3, 'is_won' => 0, 'is_lost' => 0],
            ['name' => 'Proposal', 'position' => 4, 'is_won' => 0, 'is_lost' => 0],
            ['name' => 'Won', 'position' => 5, 'is_won' => 1, 'is_lost' => 0],
            ['name' => 'Lost', 'position' => 6, 'is_won' => 0, 'is_lost' => 1],
        ] as $stage) {
            DB::table('crm_lead_stages')->updateOrInsert(
                ['tenant_id' => $tenantId, 'name' => $stage['name']],
                [
                    'position' => $stage['position'],
                    'is_won' => $stage['is_won'],
                    'is_lost' => $stage['is_lost'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $user = User::factory()->create([
            'tenant_id' => $tenantId,
            'is_admin' => $isAdmin ? 1 : 0,
        ]);

        return [$tenantId, $user];
    }
}
