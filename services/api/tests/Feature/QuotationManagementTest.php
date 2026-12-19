<?php

namespace Tests\Feature;

use App\Models\CustomerRequirement;
use App\Models\Organization;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_and_submits_calculated_quotation(): void
    {
        $admin = User::factory()->create();
        $platform = Organization::create(['name' => 'Platform', 'type' => 'platform', 'status' => 'active']);
        $platform->memberships()->create(['user_id' => $admin->id, 'role_key' => 'platform_admin', 'status' => 'active']);
        $customer = Organization::create(['name' => 'Customer', 'type' => 'customer', 'status' => 'active']);
        $supplier = Organization::create(['name' => 'Supplier', 'type' => 'supplier', 'status' => 'active']);
        $requirement = CustomerRequirement::create(['customer_organization_id' => $customer->id, 'reference' => 'REQ-1', 'title' => 'Ambient space', 'emirate' => 'Dubai', 'storage_type' => 'ambient', 'required_capacity_sqm' => 500, 'status' => 'qualified']);
        $warehouse = Warehouse::create(['supplier_organization_id' => $supplier->id, 'reference' => 'WH-1', 'name' => 'Warehouse', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'ambient', 'total_capacity_sqm' => 1000, 'available_capacity_sqm' => 800, 'rate_period' => 'month', 'status' => 'published']);
        $headers = ['Authorization' => 'Bearer '.$admin->createToken('test')->plainTextToken, 'X-Organization-ID' => $platform->public_id];

        $created = $this->postJson('/api/v1/admin/quotations', ['requirement_id' => $requirement->public_id, 'warehouse_id' => $warehouse->public_id, 'reference' => 'Q-2026-001', 'capacity_sqm' => 500, 'rate' => 40, 'rate_period' => 'month', 'tax_amount' => 1000, 'valid_until' => '2026-12-31'], $headers)
            ->assertCreated()->assertJsonPath('data.subtotal', '20000.00')->assertJsonPath('data.total_amount', '21000.00');
        $id = $created->json('data.id');
        $this->patchJson("/api/v1/admin/quotations/{$id}/status", ['status' => 'submitted'], $headers)->assertOk()->assertJsonPath('data.status', 'submitted');
        $this->assertDatabaseHas('customer_requirements', ['id' => $requirement->id, 'status' => 'quoted']);
        $this->assertDatabaseHas('event_outbox', ['aggregate_id' => $id, 'event_name' => 'quotation.status.updated']);
    }
}
