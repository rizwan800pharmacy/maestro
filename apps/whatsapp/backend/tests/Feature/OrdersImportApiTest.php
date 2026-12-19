<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrdersImportApiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }

    public function test_order_import_is_idempotent_with_retry_safe_key(): void
    {
        [$tenantId, $admin] = $this->seedTenantAdminWithFeature('CRM_CONTACTS', true, 'tenant-orders-import-a');
        Sanctum::actingAs($admin);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971500611111',
            'phone_e164' => '+971500611111',
            'name' => 'Order Import',
            'locale' => 'en',
        ]);

        $payload = [
            'source_system' => 'manual',
            'rows' => [
                [
                    'idempotency_key' => 'row-1001',
                    'external_order_id' => 'EXT-1001',
                    'order_no' => 'SO-1001',
                    'status' => 'new',
                    'currency' => 'AED',
                    'total_amount' => 250.50,
                    'placed_at' => now()->toISOString(),
                    'contact_id' => $contact->id,
                ],
            ],
        ];

        $this->postJson('/api/crm/orders/import', $payload)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->postJson('/api/crm/orders/import', $payload)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(1, DB::table('crm_orders')->where('tenant_id', $tenantId)->count());
        $this->assertSame(1, DB::table('crm_order_import_rows')->where('tenant_id', $tenantId)->count());
    }

    public function test_crm_contact_orders_endpoint_reads_imported_crm_orders(): void
    {
        [$tenantId, $admin] = $this->seedTenantAdminWithFeature('CRM_CONTACTS', true, 'tenant-orders-import-b');
        Sanctum::actingAs($admin);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971500622222',
            'phone_e164' => '+971500622222',
            'name' => 'Order Read',
            'locale' => 'en',
        ]);

        DB::table('crm_orders')->insert([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'source_system' => 'manual',
            'external_order_id' => 'EXT-2001',
            'order_no' => 'SO-2001',
            'status' => 'processing',
            'currency' => 'AED',
            'total_amount' => 90.00,
            'placed_at' => now(),
            'payload_json' => json_encode(['note' => 'demo']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->getJson("/api/crm/contacts/{$contact->id}/orders")
            ->assertOk()
            ->assertJsonPath('meta.source', 'crm_orders')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.external_order_id', 'EXT-2001');
    }

    public function test_order_import_requires_import_permission(): void
    {
        [$tenantId] = $this->seedTenantAdminWithFeature('CRM_CONTACTS', true, 'tenant-orders-import-c');

        $user = User::factory()->create([
            'tenant_id' => $tenantId,
            'is_admin' => 0,
            'is_super_admin' => 0,
            'permissions_json' => ['crm.orders.view'],
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/crm/orders/import', [
            'source_system' => 'manual',
            'rows' => [
                [
                    'idempotency_key' => 'row-3001',
                    'external_order_id' => 'EXT-3001',
                ],
            ],
        ])->assertStatus(403);
    }

    public function test_failed_import_rows_can_be_listed_and_retried(): void
    {
        [$tenantId, $admin] = $this->seedTenantAdminWithFeature('CRM_CONTACTS', true, 'tenant-orders-import-d');
        Sanctum::actingAs($admin);

        $payload = [
            'source_system' => 'manual',
            'rows' => [
                [
                    'idempotency_key' => 'row-failed-1',
                    'external_order_id' => 'EXT-FAILED-1',
                    'order_no' => 'SO-FAILED-1',
                    'status' => 'new',
                    'currency' => 'AED',
                    'total_amount' => 19.99,
                    'placed_at' => now()->toISOString(),
                    'wa_id' => '971500633333',
                ],
            ],
        ];

        $this->postJson('/api/crm/orders/import', $payload)
            ->assertOk()
            ->assertJsonPath('data.failed', 1);

        $listResponse = $this->getJson('/api/crm/orders/import-rows?status=failed')
            ->assertOk()
            ->assertJsonPath('success', true);

        $rowId = (int) $listResponse->json('data.0.id');
        $this->assertGreaterThan(0, $rowId);

        Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971500633333',
            'phone_e164' => '+971500633333',
            'name' => 'Retry Contact',
            'locale' => 'en',
        ]);

        $this->postJson("/api/crm/orders/import-rows/{$rowId}/retry")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'created');

        $this->assertDatabaseHas('crm_orders', [
            'tenant_id' => $tenantId,
            'external_order_id' => 'EXT-FAILED-1',
        ]);

        $this->assertDatabaseHas('crm_order_import_rows', [
            'id' => $rowId,
            'tenant_id' => $tenantId,
            'status' => 'processed',
        ]);
    }

    private function seedTenantAdminWithFeature(string $featureKey, bool $enabled, string $slug): array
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
