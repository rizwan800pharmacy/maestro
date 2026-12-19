<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContactOptInsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_opt_in_route_is_blocked_without_optin_permission(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeature('CRM_OPT_INS', true);
        Sanctum::actingAs($user);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971500001001',
            'phone_e164' => '+971500001001',
            'name' => 'Blocked Contact',
            'locale' => 'en',
        ]);

        $this->postJson("/api/contacts/{$contact->id}/opt-ins", [
            'channel' => 'whatsapp',
            'opted_in' => true,
        ])->assertStatus(403);
    }

    public function test_contact_opt_in_can_be_saved_and_is_tenant_isolated(): void
    {
        [$tenantA, $userA] = $this->seedTenantUserWithFeature('CRM_OPT_INS', true, 'tenant-a', true);
        [$tenantB] = $this->seedTenantUserWithFeature('CRM_OPT_INS', true, 'tenant-b');
        Sanctum::actingAs($userA);

        $contactA = Contact::query()->create([
            'tenant_id' => $tenantA,
            'wa_id' => '971500002001',
            'phone_e164' => '+971500002001',
            'name' => 'Tenant A Contact',
            'locale' => 'en',
        ]);

        $contactB = Contact::query()->create([
            'tenant_id' => $tenantB,
            'wa_id' => '971500002002',
            'phone_e164' => '+971500002002',
            'name' => 'Tenant B Contact',
            'locale' => 'en',
        ]);

        $this->postJson("/api/contacts/{$contactA->id}/opt-ins", [
            'channel' => 'whatsapp',
            'opted_in' => true,
            'consent_text' => 'Customer agreed in chat',
            'consent_meta_json' => ['source' => 'chat'],
        ])->assertOk()->assertJsonPath('data.channel', 'whatsapp');

        $this->getJson("/api/contacts/{$contactA->id}/opt-ins")
            ->assertOk()
            ->assertJsonPath('data.0.channel', 'whatsapp');

        // Tenant A should not read tenant B contact opt-ins.
        $this->getJson("/api/contacts/{$contactB->id}/opt-ins")->assertStatus(404);
    }

    private function seedTenantUserWithFeature(
        string $featureKey,
        bool $enabled,
        string $slug = 'tenant-test',
        bool $isAdmin = false
    ): array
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
