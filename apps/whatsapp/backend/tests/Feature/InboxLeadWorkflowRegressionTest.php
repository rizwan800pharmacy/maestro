<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InboxLeadWorkflowRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }

    public function test_assigned_agent_can_pin_link_lead_and_unpin_without_breaking_conversation_state(): void
    {
        [$tenantId, $agent] = $this->seedTenantUserWithFeatures(
            ['CRM_LEADS' => true, 'CRM_TIMELINE' => true],
            'tenant-inbox-regression-a'
        );
        Sanctum::actingAs($agent);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971500511111',
            'phone_e164' => '+971500511111',
            'name' => 'Inbox Regression',
            'locale' => 'en',
        ]);

        $conversationId = DB::table('conversations')->insertGetId([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'department_id' => null,
            'assigned_to' => $agent->id,
            'status' => 'open',
            'priority' => 'normal',
            'unread_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson("/api/conversations/{$conversationId}/pin", ['duration' => 240])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('conversation_pins', [
            'conversation_id' => $conversationId,
            'user_id' => $agent->id,
        ]);

        $this->postJson("/api/crm/conversations/{$conversationId}/link-lead")
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('created', true);

        $conversation = DB::table('conversations')->where('id', $conversationId)->first();
        $this->assertNotNull($conversation);
        $this->assertSame((int) $agent->id, (int) $conversation->assigned_to);
        $this->assertSame('open', (string) $conversation->status);

        $this->postJson("/api/conversations/{$conversationId}/unpin")
            ->assertOk();

        $this->assertDatabaseMissing('conversation_pins', [
            'conversation_id' => $conversationId,
            'user_id' => $agent->id,
        ]);
    }

    public function test_non_assigned_agent_cannot_put_conversation_on_hold(): void
    {
        [$tenantId, $assignedAgent] = $this->seedTenantUserWithFeatures(
            ['CRM_LEADS' => true],
            'tenant-inbox-regression-b'
        );
        $otherAgent = User::factory()->create([
            'tenant_id' => $tenantId,
            'is_admin' => 0,
        ]);
        Sanctum::actingAs($otherAgent);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971500522222',
            'phone_e164' => '+971500522222',
            'name' => 'Onhold Guard',
            'locale' => 'en',
        ]);

        $conversationId = DB::table('conversations')->insertGetId([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'department_id' => null,
            'assigned_to' => $assignedAgent->id,
            'status' => 'open',
            'priority' => 'normal',
            'unread_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson("/api/conversations/{$conversationId}/onhold", [
            'reason' => 'Need manager approval',
        ])->assertStatus(400);
    }

    private function seedTenantUserWithFeatures(array $features, string $slug): array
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

        $user = User::factory()->create([
            'tenant_id' => $tenantId,
            'is_admin' => 0,
        ]);

        return [$tenantId, $user];
    }
}

