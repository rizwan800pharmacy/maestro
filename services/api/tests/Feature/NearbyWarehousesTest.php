<?php
namespace Tests\Feature;
use App\Models\Organization;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class NearbyWarehousesTest extends TestCase
{
    use RefreshDatabase;
    public function test_nearby_orders_only_geocoded_published_warehouses_with_sufficient_capacity(): void
    {
        $supplier = Organization::create(['name' => 'Supplier', 'type' => 'supplier', 'status' => 'active']);
        foreach ([['Near',25.01,55.0,300,'published'],['Far',25.5,55.0,300,'published'],['Small',25.0,55.0,10,'published'],['Draft',25.0,55.0,300,'draft'],['Unknown',null,null,300,'published']] as [$name,$lat,$lng,$capacity,$status]) {
            Warehouse::create(['supplier_organization_id'=>$supplier->id,'reference'=>'TEST-'.$name,'name'=>$name,'emirate'=>'Dubai','city'=>'Dubai','storage_type'=>'ambient','total_capacity_sqm'=>500,'available_capacity_sqm'=>$capacity,'status'=>$status,'latitude'=>$lat,'longitude'=>$lng]);
        }
        $this->getJson('/api/v1/warehouses/nearby?latitude=25&longitude=55&quantity=100')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.name', 'Near')->assertJsonPath('data.1.name', 'Far');
        $this->getJson('/api/v1/warehouses/nearby?latitude=91&longitude=55')->assertUnprocessable();
    }
}
