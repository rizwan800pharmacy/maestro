<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TagsUnificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_syncing_conversation_tags_updates_unified_and_legacy_catalogs(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeature('PANEL_TAGS', true, 'tenant-tags-a', true);
        Sanctum::actingAs($user);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971507111111',
            'phone_e164' => '+971507111111',
            'name' => 'Tag Contact',
            'locale' => 'en',
        ]);

        $conversation = Conversation::query()->create([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'status' => 'open',
            'priority' => 'normal',
        ]);

        $this->postJson("/api/conversations/{$conversation->id}/tags", [
            'tags' => ['vip', 'urgent', 'vip'],
        ])->assertOk()->assertJsonPath('data.tags.0', 'vip');

        $conversation->refresh();
        $this->assertSame(['vip', 'urgent'], $conversation->tags);

        $this->assertDatabaseHas('conversation_tags', [
            'tenant_id' => $tenantId,
            'name' => 'vip',
            'enabled' => 1,
        ]);

        $this->assertDatabaseHas('crm_tags', [
            'tenant_id' => $tenantId,
            'name' => 'urgent',
            'enabled' => 1,
        ]);

        $crmTagId = DB::table('crm_tags')
            ->where('tenant_id', $tenantId)
            ->where('name', 'vip')
            ->value('id');

        $this->assertDatabaseHas('crm_conversation_tags', [
            'tenant_id' => $tenantId,
            'conversation_id' => $conversation->id,
            'crm_tag_id' => $crmTagId,
        ]);
    }

    public function test_tags_api_is_tenant_isolated(): void
    {
        [$tenantA, $userA] = $this->seedTenantUserWithFeature('PANEL_TAGS', true, 'tenant-tags-b', true);
        [$tenantB] = $this->seedTenantUserWithFeature('PANEL_TAGS', true, 'tenant-tags-c', true);
        Sanctum::actingAs($userA);

        DB::table('crm_tags')->insert([
            [
                'tenant_id' => $tenantA,
                'name' => 'A-Only',
                'slug' => 'a-only',
                'enabled' => 1,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tenant_id' => $tenantB,
                'name' => 'B-Only',
                'slug' => 'b-only',
                'enabled' => 1,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->getJson('/api/tags')->assertOk();
        $names = array_map(fn ($row) => $row['name'], $response->json('data'));

        $this->assertContains('A-Only', $names);
        $this->assertNotContains('B-Only', $names);
    }

    public function test_tags_api_is_blocked_when_panel_tags_feature_disabled(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeature('PANEL_TAGS', false, 'tenant-tags-d');
        Sanctum::actingAs($user);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971507222222',
            'phone_e164' => '+971507222222',
            'name' => 'No Feature Contact',
            'locale' => 'en',
        ]);

        $conversation = Conversation::query()->create([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'status' => 'open',
            'priority' => 'normal',
        ]);

        $this->getJson('/api/tags')
            ->assertStatus(403)
            ->assertJsonPath('feature_key', 'PANEL_TAGS');

        $this->postJson("/api/conversations/{$conversation->id}/tags", ['tags' => ['vip']])
            ->assertStatus(403)
            ->assertJsonPath('feature_key', 'PANEL_TAGS');
    }

    private function seedTenantUserWithFeature(string $featureKey, bool $enabled, string $slug, bool $isAdmin = false): array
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
            'is_admin' => $isAdmin ? 1 : 0,
        ]);

        return [$tenantId, $user];
    }
}
