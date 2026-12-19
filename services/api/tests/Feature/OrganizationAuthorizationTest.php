<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_list_organizations_and_members_for_selected_organization(): void
    {
        $user = User::factory()->create();
        $organization = Organization::create(['name' => 'Gulf Trading', 'type' => 'customer', 'status' => 'active']);
        $organization->memberships()->create(['user_id' => $user->id, 'status' => 'active', 'role_key' => 'customer_owner']);
        $token = $user->createToken('test')->plainTextToken;
        $headers = ['Authorization' => "Bearer {$token}", 'X-Organization-ID' => $organization->public_id];

        $this->getJson('/api/v1/organizations', $headers)->assertOk()
            ->assertJsonPath('data.0.permissions.0', 'organization.read')
            ->assertJsonPath('data.0.permissions.1', 'organization.team.manage');
        $this->getJson('/api/v1/organizations/current/members', $headers)->assertOk()
            ->assertJsonPath('data.0.email', $user->email);
    }

    public function test_member_without_permission_cannot_view_team(): void
    {
        $user = User::factory()->create();
        $organization = Organization::create(['name' => 'Gulf Trading', 'type' => 'customer', 'status' => 'active']);
        $organization->memberships()->create(['user_id' => $user->id, 'status' => 'active', 'role_key' => 'customer_member']);
        $token = $user->createToken('test')->plainTextToken;

        $this->getJson('/api/v1/organizations/current/members', [
            'Authorization' => "Bearer {$token}",
            'X-Organization-ID' => $organization->public_id,
        ])->assertForbidden();
    }

    public function test_organization_context_is_required_and_cannot_cross_tenants(): void
    {
        $user = User::factory()->create();
        $organization = Organization::create(['name' => 'Owned', 'type' => 'customer', 'status' => 'active']);
        $organization->memberships()->create(['user_id' => $user->id, 'status' => 'active', 'role_key' => 'customer_owner']);
        $other = Organization::create(['name' => 'Other', 'type' => 'customer', 'status' => 'active']);
        $token = $user->createToken('test')->plainTextToken;

        $this->getJson('/api/v1/organizations/current/members', ['Authorization' => "Bearer {$token}"])->assertBadRequest();
        $this->getJson('/api/v1/organizations/current/members', [
            'Authorization' => "Bearer {$token}",
            'X-Organization-ID' => $other->public_id,
        ])->assertForbidden();
    }
}
