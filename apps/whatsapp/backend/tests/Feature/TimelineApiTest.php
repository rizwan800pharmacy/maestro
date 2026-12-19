<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TimelineApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_message_creation_creates_timeline_event(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeature('CRM_TIMELINE', true, 'tenant-timeline-a');
        Sanctum::actingAs($user);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971504111111',
            'phone_e164' => '+971504111111',
            'name' => 'Timeline Contact',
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

        Message::query()->create([
            'id' => (string) Str::ulid(),
            'tenant_id' => $tenantId,
            'conversation_id' => $conversationId,
            'direction' => 'in',
            'type' => 'text',
            'body' => 'Hello from WhatsApp',
            'metadata' => ['from' => '971504111111'],
            'send_status' => 'delivered',
        ]);

        $this->assertDatabaseHas('crm_timeline_events', [
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'type' => 'whatsapp_message_received',
        ]);
    }

    public function test_contact_timeline_endpoint_is_tenant_isolated(): void
    {
        [$tenantA, $userA] = $this->seedTenantUserWithFeature('CRM_TIMELINE', true, 'tenant-timeline-b');
        [$tenantB] = $this->seedTenantUserWithFeature('CRM_TIMELINE', true, 'tenant-timeline-c');
        Sanctum::actingAs($userA);

        $contactAId = DB::table('contacts')->insertGetId([
            'tenant_id' => $tenantA,
            'wa_id' => '971505111111',
            'phone_e164' => '+971505111111',
            'name' => 'Tenant A',
            'locale' => 'en',
            'blocked' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $contactBId = DB::table('contacts')->insertGetId([
            'tenant_id' => $tenantB,
            'wa_id' => '971505222222',
            'phone_e164' => '+971505222222',
            'name' => 'Tenant B',
            'locale' => 'en',
            'blocked' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('crm_timeline_events')->insert([
            [
                'tenant_id' => $tenantA,
                'contact_id' => $contactAId,
                'type' => 'note_added',
                'payload_json' => json_encode(['note' => 'A Note']),
                'occurred_at' => now(),
                'created_by' => $userA->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tenant_id' => $tenantB,
                'contact_id' => $contactBId,
                'type' => 'note_added',
                'payload_json' => json_encode(['note' => 'B Note']),
                'occurred_at' => now(),
                'created_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->getJson("/api/contacts/{$contactAId}/timeline")->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('note_added', $response->json('data.0.type'));

        $this->getJson("/api/contacts/{$contactBId}/timeline")->assertStatus(404);
    }

    public function test_feature_gate_blocks_timeline_endpoint_when_disabled(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeature('CRM_TIMELINE', false, 'tenant-timeline-d');
        Sanctum::actingAs($user);

        $contactId = DB::table('contacts')->insertGetId([
            'tenant_id' => $tenantId,
            'wa_id' => '971506111111',
            'phone_e164' => '+971506111111',
            'name' => 'Feature Off',
            'locale' => 'en',
            'blocked' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->getJson("/api/contacts/{$contactId}/timeline")
            ->assertStatus(403)
            ->assertJsonPath('feature_key', 'CRM_TIMELINE');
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
            'is_admin' => 0,
        ]);

        return [$tenantId, $user];
    }
}
