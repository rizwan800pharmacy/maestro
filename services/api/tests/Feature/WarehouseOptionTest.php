<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseOptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_manage_options_and_public_api_only_returns_active_values(): void
    {
        $user = User::factory()->create();
        $platform = Organization::create(['name' => 'LOGISTI Platform', 'type' => 'platform', 'status' => 'active']);
        $platform->memberships()->create(['user_id' => $user->id, 'role_key' => 'platform_admin', 'status' => 'active']);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken, 'X-Organization-ID' => $platform->public_id];

        $created = $this->postJson('/api/v1/admin/warehouse-options', [
            'group' => 'storage_category',
            'key' => 'automotive_parts',
            'label' => 'Automotive parts',
            'active' => true,
            'sort_order' => 90,
        ], $headers)->assertCreated()->assertJsonPath('data.key', 'automotive_parts');

        $id = $created->json('data.id');
        $this->getJson('/api/v1/warehouse-options')
            ->assertOk()
            ->assertJsonFragment(['key' => 'automotive_parts', 'label' => 'Automotive parts']);

        $this->putJson("/api/v1/admin/warehouse-options/{$id}", [
            'label' => 'Vehicle parts',
            'active' => false,
            'sort_order' => 91,
        ], $headers)->assertOk()->assertJsonPath('data.active', false);

        $this->getJson('/api/v1/warehouse-options')
            ->assertOk()
            ->assertJsonMissing(['key' => 'automotive_parts']);
        $this->getJson('/api/v1/admin/warehouse-options', $headers)
            ->assertOk()
            ->assertJsonFragment(['key' => 'automotive_parts', 'label' => 'Vehicle parts', 'active' => false]);
    }

    public function test_option_keys_are_unique_inside_a_group(): void
    {
        $user = User::factory()->create();
        $platform = Organization::create(['name' => 'LOGISTI Platform', 'type' => 'platform', 'status' => 'active']);
        $platform->memberships()->create(['user_id' => $user->id, 'role_key' => 'platform_admin', 'status' => 'active']);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken, 'X-Organization-ID' => $platform->public_id];

        $this->postJson('/api/v1/admin/warehouse-options', ['group' => 'storage_type', 'key' => 'ambient', 'label' => 'Duplicate'], $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('key');
    }
}
