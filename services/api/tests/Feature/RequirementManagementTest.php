<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequirementManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_qualifies_and_lists_requirement(): void
    {
        $admin = User::factory()->create();
        $platform = Organization::create(['name' => 'Platform', 'type' => 'platform', 'status' => 'active']);
        $platform->memberships()->create(['user_id' => $admin->id, 'role_key' => 'platform_admin', 'status' => 'active']);
        $customer = Organization::create(['name' => 'Retail Customer', 'type' => 'customer', 'status' => 'active']);
        $headers = ['Authorization' => 'Bearer '.$admin->createToken('test')->plainTextToken, 'X-Organization-ID' => $platform->public_id];

        $created = $this->postJson('/api/v1/admin/requirements', ['customer_id' => $customer->public_id, 'reference' => 'REQ-2026-001', 'title' => 'Dubai ambient storage', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'ambient', 'required_capacity_sqm' => 1200, 'required_from' => '2026-11-01', 'required_until' => '2027-10-31', 'goods_description' => 'Packaged retail inventory'], $headers)
            ->assertCreated()->assertJsonPath('data.status', 'received');
        $id = $created->json('data.id');
        $this->patchJson("/api/v1/admin/requirements/{$id}/status", ['status' => 'qualified'], $headers)->assertOk()->assertJsonPath('data.status', 'qualified');
        $this->getJson('/api/v1/admin/requirements?search=Dubai', $headers)->assertOk()->assertJsonCount(1, 'data');
        $this->assertDatabaseHas('event_outbox', ['aggregate_id' => $id, 'event_name' => 'requirement.status.updated']);
    }
}
