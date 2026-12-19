<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Conversation;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TenancyFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_from_tenant_a_cannot_read_tenant_b_conversation_via_global_scope(): void
    {
        $tenantA = $this->createTenant('tenant-a');
        $tenantB = $this->createTenant('tenant-b');

        $contactA = Contact::query()->create([
            'tenant_id' => $tenantA,
            'wa_id' => '971500000001',
            'phone_e164' => '+971500000001',
            'name' => 'A Contact',
            'locale' => 'en',
        ]);

        $contactB = Contact::query()->create([
            'tenant_id' => $tenantB,
            'wa_id' => '971500000002',
            'phone_e164' => '+971500000002',
            'name' => 'B Contact',
            'locale' => 'en',
        ]);

        Conversation::query()->create([
            'tenant_id' => $tenantA,
            'contact_id' => $contactA->id,
            'status' => 'open',
            'priority' => 'normal',
        ]);

        $conversationB = Conversation::query()->create([
            'tenant_id' => $tenantB,
            'contact_id' => $contactB->id,
            'status' => 'open',
            'priority' => 'normal',
        ]);

        Route::middleware(['auth:sanctum', 'tenant.resolve'])
            ->get('/api/test-tenant-isolation', function () use ($conversationB) {
                $found = Conversation::query()->find($conversationB->id);
                return response()->json(['found' => $found !== null]);
            });

        $userA = User::factory()->create(['tenant_id' => $tenantA]);
        Sanctum::actingAs($userA);

        $this->getJson('/api/test-tenant-isolation')
            ->assertOk()
            ->assertJson(['found' => false]);
    }

    public function test_middleware_resolves_tenant_from_slug_header(): void
    {
        $tenantId = $this->createTenant('tenant-header');

        Route::middleware(['tenant.resolve'])
            ->get('/api/test-tenant-resolve', function (TenantContext $tenantContext) {
                return response()->json(['tenant_id' => $tenantContext->tenantId()]);
            });

        $this->withHeaders(['X-Tenant-Slug' => 'tenant-header'])
            ->getJson('/api/test-tenant-resolve')
            ->assertOk()
            ->assertJson(['tenant_id' => $tenantId]);
    }

    private function createTenant(string $slug): int
    {
        return DB::table('saas_tenants')->insertGetId([
            'slug' => $slug,
            'name' => ucfirst($slug),
            'status' => 'active',
            'timezone' => 'Asia/Dubai',
            'locale' => 'en',
            'is_default' => 0,
            'db_mode' => 'shared',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
