<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReviewModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_moderate_reviews_and_public_catalog_hides_pending_feedback(): void
    {
        $admin = User::factory()->create();
        $platform = Organization::create(['name' => 'Platform', 'type' => 'platform', 'status' => 'active']);
        $platform->memberships()->create(['user_id' => $admin->id, 'role_key' => 'platform_admin', 'status' => 'active']);
        $supplier = Organization::create(['name' => 'Review Supplier', 'type' => 'supplier', 'status' => 'active']);
        $warehouse = Warehouse::create(['supplier_organization_id' => $supplier->id, 'reference' => 'WH-REVIEW', 'name' => 'Review Hub', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'ambient', 'total_capacity_sqm' => 1000, 'available_capacity_sqm' => 900, 'status' => 'published']);
        $reviewId = (string) str()->ulid();
        DB::table('warehouse_reviews')->insert(['public_id' => $reviewId, 'booking_id' => DB::table('bookings')->insertGetId(['public_id' => (string) str()->ulid(), 'reference' => 'B-REVIEW', 'quotation_id' => DB::table('quotations')->insertGetId(['public_id' => (string) str()->ulid(), 'reference' => 'Q-REVIEW', 'customer_requirement_id' => DB::table('customer_requirements')->insertGetId(['public_id' => (string) str()->ulid(), 'reference' => 'REQ-REVIEW', 'customer_organization_id' => $supplier->id, 'title' => 'Review', 'emirate' => 'Dubai', 'storage_type' => 'ambient', 'required_capacity_sqm' => 10, 'status' => 'received', 'created_by' => $admin->id, 'created_at' => now(), 'updated_at' => now()]), 'warehouse_id' => $warehouse->id, 'supplier_organization_id' => $supplier->id, 'capacity_sqm' => 10, 'rate' => 1, 'rate_period' => 'month', 'subtotal' => 10, 'total_amount' => 10, 'currency' => 'AED', 'valid_until' => now()->addDay(), 'status' => 'accepted', 'created_by' => $admin->id, 'created_at' => now(), 'updated_at' => now()]), 'customer_organization_id' => $supplier->id, 'supplier_organization_id' => $supplier->id, 'warehouse_id' => $warehouse->id, 'capacity_sqm' => 10, 'rate' => 1, 'rate_period' => 'month', 'subtotal' => 10, 'total_amount' => 10, 'currency' => 'AED', 'start_date' => now()->toDateString(), 'end_date' => now()->addDay()->toDateString(), 'status' => 'completed', 'created_by' => $admin->id, 'created_at' => now(), 'updated_at' => now()]), 'warehouse_id' => $warehouse->id, 'customer_organization_id' => $supplier->id, 'rating' => 5, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        $headers = ['Authorization' => 'Bearer '.$admin->createToken('test')->plainTextToken, 'X-Organization-ID' => $platform->public_id];

        $this->getJson('/api/v1/warehouses/WH-REVIEW')->assertOk()->assertJsonCount(0, 'data.reviews');
        $this->getJson('/api/v1/admin/reviews', $headers)->assertOk()->assertJsonPath('data.0.public_id', $reviewId);
        $this->patchJson('/api/v1/admin/reviews/'.$reviewId.'/status', ['status' => 'published'], $headers)->assertOk()->assertJsonPath('data.status', 'published');
        $this->getJson('/api/v1/warehouses/WH-REVIEW')->assertOk()->assertJsonPath('data.reviews.0.rating', 5);
    }
}
