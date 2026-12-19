<?php

namespace Tests\Feature;

use App\Models\OwnerUser;
use App\Models\SaasPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerPanelSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_super_admin_owner_user_cannot_access_owner_panel(): void
    {
        $owner = OwnerUser::query()->create([
            'name' => 'Limited Owner',
            'email' => 'limited-owner@example.com',
            'password' => 'password',
            'is_active' => true,
            'is_super_admin' => false,
        ]);

        $response = $this->actingAs($owner, 'owner')->get('/owner');

        $this->assertContains($response->getStatusCode(), [302, 403]);
    }

    public function test_saas_model_changes_are_written_to_audit_logs(): void
    {
        $owner = OwnerUser::query()->create([
            'name' => 'Super Owner',
            'email' => 'super-owner@example.com',
            'password' => 'password',
            'is_active' => true,
            'is_super_admin' => true,
        ]);

        $this->actingAs($owner, 'owner');

        $plan = SaasPlan::query()->create([
            'code' => 'audit-plan',
            'name' => 'Audit Plan',
            'price_monthly' => 10,
            'is_active' => true,
            'limits_json' => ['contacts' => 1000],
        ]);

        $plan->update(['name' => 'Audit Plan Updated']);
        $plan->delete();

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'saas.plan.created',
            'actor_type' => 'owner_user',
            'actor_id' => $owner->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'saas.plan.updated',
            'actor_type' => 'owner_user',
            'actor_id' => $owner->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'saas.plan.deleted',
            'actor_type' => 'owner_user',
            'actor_id' => $owner->id,
        ]);
    }
}

