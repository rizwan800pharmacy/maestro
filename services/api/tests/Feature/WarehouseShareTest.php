<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseShareTest extends TestCase
{
    use RefreshDatabase;

    public function test_share_links_show_only_selected_published_warehouses_and_record_visits(): void
    {
        config()->set('services.support.integration_token', 'test-token');
        $supplier = Organization::create(['name' => 'Supplier', 'type' => 'supplier', 'status' => 'active']);
        $one = Warehouse::create(['supplier_organization_id' => $supplier->id, 'reference' => 'T1', 'name' => 'One', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'ambient', 'total_capacity_sqm' => 100, 'available_capacity_sqm' => 50, 'rate_period' => 'month', 'status' => 'published']);
        $two = Warehouse::create(['supplier_organization_id' => $supplier->id, 'reference' => 'T2', 'name' => 'Two', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'ambient', 'total_capacity_sqm' => 100, 'available_capacity_sqm' => 50, 'rate_period' => 'month', 'status' => 'published']);
        $body = ['external_key' => 'test-share-1', 'warehouse_ids' => [$one->public_id], 'lead_id' => 'lead-1'];
        $this->postJson('/api/v1/integrations/support/warehouse-shares', $body)->assertUnauthorized();
        $headers = ['X-Support-Integration-Token' => 'test-token'];
        $created = $this->postJson('/api/v1/integrations/support/warehouse-shares', $body, $headers)->assertCreated();
        parse_str((string) parse_url($created->json('data.url'), PHP_URL_QUERY), $query);
        $token = $query['token'];
        $this->postJson('/api/v1/integrations/support/warehouse-shares', $body, $headers)->assertOk()->assertJsonPath('data.url', $created->json('data.url'));
        $this->getJson('/api/v1/warehouse-shares/'.$token)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $one->public_id);
        $this->postJson('/api/v1/warehouse-shares/'.$token.'/visits', [])->assertOk();
        $this->postJson('/api/v1/warehouse-shares/'.$token.'/visits', ['warehouse_id' => $one->public_id])->assertOk();
        $this->postJson('/api/v1/warehouse-shares/'.$token.'/visits', ['warehouse_id' => $two->public_id])->assertNotFound();
        $this->assertDatabaseHas('warehouse_share_links', ['external_key' => 'test-share-1', 'lead_id' => 'lead-1', 'visit_count' => 1]);
        $this->assertDatabaseCount('warehouse_share_visits', 2);
    }
}
