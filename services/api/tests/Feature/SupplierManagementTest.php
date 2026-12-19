<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_creates_lists_and_approves_supplier(): void
    {
        $user = User::factory()->create();
        $platform = Organization::create(['name' => 'LOGISTI Platform', 'type' => 'platform', 'status' => 'active']);
        $platform->memberships()->create(['user_id' => $user->id, 'status' => 'active', 'role_key' => 'platform_admin']);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken, 'X-Organization-ID' => $platform->public_id];

        $created = $this->postJson('/api/v1/admin/suppliers', [
            'company_name' => 'Gulf Storage LLC', 'contact_name' => 'Nadia Khan',
            'contact_email' => 'nadia@example.com', 'contact_phone' => '+971501234567',
            'trade_license_number' => 'CN-10203', 'tax_registration_number' => '100200300400005',
        ], $headers)->assertCreated()->assertJsonPath('data.onboarding_status', 'draft');

        $supplier = $created->json('data.id');
        $this->getJson('/api/v1/admin/suppliers?search=Gulf', $headers)->assertOk()->assertJsonCount(1, 'data');
        $this->patchJson("/api/v1/admin/suppliers/{$supplier}/status", ['status' => 'approved'], $headers)
            ->assertOk()->assertJsonPath('data.organization_status', 'active')->assertJsonPath('data.onboarding_status', 'approved');
        $this->assertDatabaseHas('audit_logs', ['action' => 'supplier.status.updated', 'resource_id' => $supplier]);
    }
}
