<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RbacAuditCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_permission_seeder_populates_catalog_table(): void
    {
        $this->seed(PermissionSeeder::class);

        $this->assertDatabaseHas('rbac_permissions', ['code' => 'panel.inbox.view']);
        $this->assertDatabaseHas('rbac_permissions', ['code' => 'crm.contacts.delete']);
        $this->assertDatabaseHas('rbac_permissions', ['code' => 'admin.feature_overrides.manage']);
    }

    public function test_non_admin_user_cannot_manage_tags(): void
    {
        [, $user] = $this->seedTenantUserWithFeatures(['PANEL_TAGS' => true], false, 'tenant-rbac-a');
        Sanctum::actingAs($user);

        $this->getJson('/api/tags')->assertStatus(403)->assertJsonPath('permission', 'panel.tags.manage');
    }

    public function test_admin_user_can_manage_tags(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeatures(['PANEL_TAGS' => true], true, 'tenant-rbac-a-admin');
        Sanctum::actingAs($user);

        DB::table('crm_tags')->insert([
            'tenant_id' => $tenantId,
            'name' => 'VIP',
            'slug' => 'vip',
            'enabled' => 1,
            'sort_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->getJson('/api/tags')->assertOk()->assertJsonPath('success', true);
    }

    public function test_non_admin_user_cannot_delete_contact_without_delete_permission(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeatures(['CRM_CONTACTS' => true], false, 'tenant-rbac-b');
        Sanctum::actingAs($user);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971581100001',
            'phone_e164' => '+971581100001',
            'name' => 'Delete Blocked',
            'locale' => 'en',
        ]);

        $this->deleteJson("/api/contacts/{$contact->id}")
            ->assertStatus(403)
            ->assertJsonPath('permission', 'crm.contacts.delete');
    }

    public function test_contact_update_is_logged_in_audit_logs(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeatures(['CRM_CONTACTS' => true], false, 'tenant-rbac-c');
        Sanctum::actingAs($user);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971581100002',
            'phone_e164' => '+971581100002',
            'name' => 'Before Name',
            'locale' => 'en',
        ]);

        $this->patchJson("/api/contacts/{$contact->id}", [
            'name' => 'After Name',
        ])->assertOk()->assertJsonPath('data.name', 'After Name');

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'crm.contact.updated',
            'actor_type' => 'user',
            'actor_id' => $user->id,
        ]);
    }

    private function seedTenantUserWithFeatures(array $features, bool $isAdmin, string $slug): array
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
            'is_admin' => $isAdmin ? 1 : 0,
        ]);

        return [$tenantId, $user];
    }
}
