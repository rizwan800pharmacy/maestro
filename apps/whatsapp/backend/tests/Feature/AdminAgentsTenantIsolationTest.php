<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminAgentsTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_agents_index_returns_only_current_tenant_users(): void
    {
        [$tenantA, $adminA] = $this->seedTenantAdmin('tenant-admin-agents-a');
        [$tenantB] = $this->seedTenantAdmin('tenant-admin-agents-b');

        User::factory()->create([
            'tenant_id' => $tenantA,
            'email' => 'agent-a1@test.local',
            'is_admin' => 0,
            'is_super_admin' => 0,
        ]);
        User::factory()->create([
            'tenant_id' => $tenantB,
            'email' => 'agent-b1@test.local',
            'is_admin' => 0,
            'is_super_admin' => 0,
        ]);

        Sanctum::actingAs($adminA);

        $response = $this->getJson('/api/admin/agents')->assertOk();
        $emails = collect($response->json('data'))->pluck('email')->values()->all();

        $this->assertContains('agent-a1@test.local', $emails);
        $this->assertNotContains('agent-b1@test.local', $emails);
    }

    private function seedTenantAdmin(string $slug): array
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

        $admin = User::factory()->create([
            'tenant_id' => $tenantId,
            'is_admin' => 1,
            'is_super_admin' => 0,
        ]);

        return [$tenantId, $admin];
    }
}

