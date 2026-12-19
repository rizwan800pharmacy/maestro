<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\SupplierProfile;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_and_publishes_supplier_warehouse(): void
    {
        $user = User::factory()->create();
        $platform = Organization::create(['name' => 'Platform', 'type' => 'platform', 'status' => 'active']);
        $platform->memberships()->create(['user_id' => $user->id, 'role_key' => 'platform_admin', 'status' => 'active']);
        $supplier = Organization::create(['name' => 'Gulf Storage', 'type' => 'supplier', 'status' => 'active']);
        SupplierProfile::create(['organization_id' => $supplier->id, 'contact_name' => 'Nadia', 'contact_email' => 'nadia@example.com', 'onboarding_status' => 'approved']);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken, 'X-Organization-ID' => $platform->public_id];

        $created = $this->postJson('/api/v1/admin/warehouses', ['supplier_id' => $supplier->public_id, 'reference' => 'WH-DXB-001', 'name' => 'Dubai Logistics Park', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'ambient', 'total_capacity_sqm' => 5000, 'available_capacity_sqm' => 3200, 'indicative_rate' => 42, 'rate_period' => 'month'], $headers)
            ->assertCreated()->assertJsonPath('data.status', 'draft');
        $id = $created->json('data.id');

        $this->patchJson("/api/v1/admin/warehouses/{$id}/status", ['status' => 'published'], $headers)
            ->assertOk()->assertJsonPath('data.status', 'published');
        $this->getJson('/api/v1/admin/warehouses?search=Dubai', $headers)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/warehouses?location=Dubai&storage_type=ambient&quantity=3000')->assertOk()->assertJsonPath('data.0.reference', 'WH-DXB-001');
        $this->getJson("/api/v1/warehouses/{$id}")->assertOk()->assertJsonPath('data.supplier_name', 'Gulf Storage');
        $this->getJson('/api/v1/warehouse-filters')->assertOk()->assertJsonPath('data.locations.0', 'Dubai');
        $this->getJson('/api/v1/admin/suppliers', $headers)->assertJsonPath('data.0.approved_warehouses', 1);
    }

    public function test_available_capacity_cannot_exceed_total(): void
    {
        $user = User::factory()->create();
        $platform = Organization::create(['name' => 'Platform', 'type' => 'platform', 'status' => 'active']);
        $platform->memberships()->create(['user_id' => $user->id, 'role_key' => 'platform_admin', 'status' => 'active']);
        $supplier = Organization::create(['name' => 'Supplier', 'type' => 'supplier', 'status' => 'active']);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken, 'X-Organization-ID' => $platform->public_id];

        $this->postJson('/api/v1/admin/warehouses', ['supplier_id' => $supplier->public_id, 'reference' => 'WH-1', 'name' => 'Invalid', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'ambient', 'total_capacity_sqm' => 100, 'available_capacity_sqm' => 101, 'rate_period' => 'month'], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('available_capacity_sqm');
    }

    public function test_public_catalog_supports_operational_and_facility_filters(): void
    {
        $supplier = Organization::create(['name' => 'Advanced Search Supplier', 'type' => 'supplier', 'status' => 'active']);
        Warehouse::create(['supplier_organization_id' => $supplier->id, 'reference' => 'WH-ADVANCED', 'name' => 'Jebel Ali Pharma Hub', 'emirate' => 'Dubai', 'city' => 'Jebel Ali', 'address' => 'South Zone', 'storage_type' => 'cold', 'operation_type' => 'logistics', 'storage_categories' => ['pharmaceutical'], 'carrier_types' => ['fcl_40_refrigerated'], 'services' => ['cross_docking'], 'security_24_7' => true, 'backup_power' => true, 'total_capacity_sqm' => 1000, 'available_capacity_sqm' => 100, 'indicative_rate' => 60, 'rate_period' => 'month', 'status' => 'published']);
        Warehouse::create(['supplier_organization_id' => $supplier->id, 'reference' => 'WH-OTHER', 'name' => 'Leasing Yard', 'emirate' => 'Sharjah', 'city' => 'Industrial Area', 'storage_type' => 'open_yard', 'operation_type' => 'leasing', 'storage_categories' => ['open_yard'], 'carrier_types' => ['bulk_break_bulk'], 'services' => ['transport'], 'security_24_7' => false, 'backup_power' => false, 'total_capacity_sqm' => 2000, 'available_capacity_sqm' => 1000, 'indicative_rate' => 20, 'rate_period' => 'month', 'status' => 'published']);

        $this->getJson('/api/v1/warehouses?q=Pharma&operation_type=logistics&storage_category=pharmaceutical&carrier_type=fcl_40_refrigerated&service=cross_docking&security_24_7=1&quantity=1000&unit=sq_ft')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.reference', 'WH-ADVANCED');
        $this->getJson('/api/v1/warehouses?operation_type=leasing&sort=price')
            ->assertOk()->assertJsonPath('data.0.reference', 'WH-OTHER');
    }
}
