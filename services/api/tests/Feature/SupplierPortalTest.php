<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_registers_and_manages_only_own_warehouse_portfolio(): void
    {
        $registered = $this->postJson('/api/v1/auth/register-supplier', ['name' => 'Nadia Owner', 'email' => 'nadia@supplier.test', 'company_name' => 'Gulf Storage', 'password' => 'SecurePass123', 'password_confirmation' => 'SecurePass123'])->assertCreated()->assertJsonPath('data.organization.type', 'supplier');
        $headers = ['Authorization' => 'Bearer '.$registered->json('data.access_token')];
        $this->postJson('/api/v1/supplier/warehouses', ['reference' => 'SUP-WH-1', 'name' => 'Supplier Warehouse', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'ambient', 'total_capacity_sqm' => 1000, 'available_capacity_sqm' => 800, 'indicative_rate' => 30, 'rate_period' => 'month', 'submit_for_review' => true], $headers)->assertCreated()->assertJsonPath('data.status', 'submitted');
        $this->getJson('/api/v1/supplier/dashboard', $headers)->assertOk()->assertJsonPath('data.summary.warehouses', 1)->assertJsonPath('data.summary.pending_review', 1)->assertJsonPath('data.warehouses.0.reference', 'SUP-WH-1')->assertJsonStructure(['data' => ['finance' => ['invoices', 'payouts', 'contracts']]]);

        $draft = $this->postJson('/api/v1/supplier/warehouses', ['reference' => 'SUP-WH-2', 'name' => 'Draft Warehouse', 'description' => 'Full service facility', 'emirate' => 'Dubai', 'city' => 'Jebel Ali', 'address' => 'JAFZA South', 'contact_phone' => '+971501234567', 'storage_type' => 'ambient', 'operation_type' => 'both', 'total_capacity_sqm' => 500, 'available_capacity_sqm' => 500, 'warehouse_area' => 650, 'warehouse_area_unit' => 'sqm', 'clear_height' => 11, 'clear_height_unit' => 'meter', 'pallet_positions' => 800, 'loading_docks' => 4, 'rate_period' => 'month', 'price_unit' => 'pallet', 'handling_fee' => 25, 'air_conditioned' => true, 'fire_safety_system' => true, 'security_24_7' => true, 'storage_categories' => ['general_goods', 'high_value'], 'carrier_types' => ['fcl_20_standard'], 'services' => ['palletizing', 'cross_docking']], $headers)->assertCreated();
        $id = $draft->json('data.id');
        $this->putJson("/api/v1/supplier/warehouses/{$id}", ['name' => 'Updated Warehouse', 'emirate' => 'Dubai', 'city' => 'Jebel Ali', 'storage_type' => 'ambient', 'total_capacity_sqm' => 500, 'available_capacity_sqm' => 450, 'indicative_rate' => 25, 'rate_period' => 'month'], $headers)->assertOk();
        $this->postJson("/api/v1/supplier/warehouses/{$id}/submit", [], $headers)->assertOk()->assertJsonPath('data.status', 'submitted');
        $this->patchJson('/api/v1/supplier/profile', ['contact_name' => 'Nadia Owner', 'contact_email' => 'nadia@supplier.test', 'contact_phone' => '+971501234567', 'trade_license_number' => 'TL-22', 'tax_registration_number' => 'TRN-22'], $headers)->assertOk()->assertJsonPath('data.tax_registration_number', 'TRN-22');
        $this->assertDatabaseHas('warehouses', ['reference' => 'SUP-WH-2', 'description' => 'Full service facility', 'warehouse_area' => 650, 'clear_height' => 11, 'price_unit' => 'pallet', 'handling_fee' => 25, 'air_conditioned' => true, 'security_24_7' => true]);
    }
}
