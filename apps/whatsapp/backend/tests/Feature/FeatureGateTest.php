<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\SaasTenantFeatureOverride;
use App\Models\SaasTenantSubscription;
use App\Services\FeatureGate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FeatureGateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_tenant_override_takes_priority_over_plan_feature(): void
    {
        $tenantId = DB::table('saas_tenants')->insertGetId([
            'slug' => 'tenant-a',
            'name' => 'Tenant A',
            'status' => 'active',
            'timezone' => 'Asia/Dubai',
            'locale' => 'en',
            'is_default' => 0,
            'db_mode' => 'shared',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $planId = DB::table('saas_plans')->insertGetId([
            'code' => 'starter',
            'name' => 'Starter',
            'price_monthly' => 0,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('saas_plan_features')->insert([
            'plan_id' => $planId,
            'feature_key' => 'CRM_CONTACTS',
            'enabled' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('saas_tenant_subscriptions')->insert([
            'tenant_id' => $tenantId,
            'plan_id' => $planId,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('saas_tenant_feature_overrides')->insert([
            'tenant_id' => $tenantId,
            'feature_key' => 'CRM_CONTACTS',
            'enabled' => 0,
            'updated_at' => now(),
            'created_at' => now(),
        ]);

        Route::middleware(['auth:sanctum', 'tenant.resolve', 'requireFeature:CRM_CONTACTS'])
            ->get('/api/test-feature-gate', fn () => response()->json(['ok' => true]));

        $user = User::factory()->create(['tenant_id' => $tenantId]);
        Sanctum::actingAs($user);

        $this->getJson('/api/test-feature-gate')->assertStatus(403);
    }

    public function test_bootstrap_returns_enabled_features_for_authenticated_tenant_user(): void
    {
        $tenantId = DB::table('saas_tenants')->insertGetId([
            'slug' => 'tenant-b',
            'name' => 'Tenant B',
            'status' => 'active',
            'timezone' => 'Asia/Dubai',
            'locale' => 'en',
            'is_default' => 0,
            'db_mode' => 'shared',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $planId = DB::table('saas_plans')->insertGetId([
            'code' => 'pro',
            'name' => 'Pro',
            'price_monthly' => 99,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('saas_plan_features')->insert([
            [
                'plan_id' => $planId,
                'feature_key' => 'CRM_CONTACTS',
                'enabled' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'plan_id' => $planId,
                'feature_key' => 'CRM_REPORTS',
                'enabled' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('saas_tenant_subscriptions')->insert([
            'tenant_id' => $tenantId,
            'plan_id' => $planId,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::factory()->create(['tenant_id' => $tenantId]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/bootstrap')->assertOk();
        $response->assertJsonPath('tenant.id', $tenantId);
        $response->assertJsonPath('user.tenant_id', $tenantId);
        $response->assertJsonPath('enabled_features.0', 'CRM_CONTACTS');
    }

    public function test_feature_cache_is_invalidated_when_override_changes(): void
    {
        $tenantId = DB::table('saas_tenants')->insertGetId([
            'slug' => 'tenant-cache-a',
            'name' => 'Tenant Cache A',
            'status' => 'active',
            'timezone' => 'Asia/Dubai',
            'locale' => 'en',
            'is_default' => 0,
            'db_mode' => 'shared',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $planId = DB::table('saas_plans')->insertGetId([
            'code' => 'cache-a-plan',
            'name' => 'Cache A Plan',
            'price_monthly' => 0,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('saas_plan_features')->insert([
            'plan_id' => $planId,
            'feature_key' => 'CRM_CONTACTS',
            'enabled' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('saas_tenant_subscriptions')->insert([
            'tenant_id' => $tenantId,
            'plan_id' => $planId,
            'status' => 'active',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $gate = app(FeatureGate::class);
        $this->assertFalse($gate->isEnabled('CRM_CONTACTS', $tenantId));

        SaasTenantFeatureOverride::query()->create([
            'tenant_id' => $tenantId,
            'feature_key' => 'CRM_CONTACTS',
            'enabled' => true,
        ]);

        $this->assertTrue($gate->isEnabled('CRM_CONTACTS', $tenantId));
    }

    public function test_feature_cache_is_invalidated_when_subscription_changes(): void
    {
        $tenantId = DB::table('saas_tenants')->insertGetId([
            'slug' => 'tenant-cache-b',
            'name' => 'Tenant Cache B',
            'status' => 'active',
            'timezone' => 'Asia/Dubai',
            'locale' => 'en',
            'is_default' => 0,
            'db_mode' => 'shared',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $planA = DB::table('saas_plans')->insertGetId([
            'code' => 'cache-b-plan-a',
            'name' => 'Plan A',
            'price_monthly' => 0,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $planB = DB::table('saas_plans')->insertGetId([
            'code' => 'cache-b-plan-b',
            'name' => 'Plan B',
            'price_monthly' => 10,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('saas_plan_features')->insert([
            [
                'plan_id' => $planA,
                'feature_key' => 'CRM_REPORTS',
                'enabled' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'plan_id' => $planB,
                'feature_key' => 'CRM_REPORTS',
                'enabled' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('saas_tenant_subscriptions')->insert([
            'tenant_id' => $tenantId,
            'plan_id' => $planA,
            'status' => 'active',
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $active = SaasTenantSubscription::query()->create([
            'tenant_id' => $tenantId,
            'plan_id' => $planA,
            'status' => 'active',
            'starts_at' => now()->subMinutes(30),
            'ends_at' => now()->addHour(),
        ]);

        $gate = app(FeatureGate::class);
        $this->assertFalse($gate->isEnabled('CRM_REPORTS', $tenantId));

        $active->update([
            'plan_id' => $planB,
            'updated_at' => now()->addSecond(),
        ]);

        $this->assertTrue($gate->isEnabled('CRM_REPORTS', $tenantId));
    }
}
