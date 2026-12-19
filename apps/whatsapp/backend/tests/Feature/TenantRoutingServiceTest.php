<?php

namespace Tests\Feature;

use App\Services\Tenancy\TenantRoutingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenantRoutingServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbound_keyword_routes_to_matching_tenant_before_default_fallback(): void
    {
        DB::table('saas_tenants')->insertGetId([
            'slug' => 'default-company',
            'name' => 'Default Company',
            'status' => 'active',
            'timezone' => 'Asia/Dubai',
            'locale' => 'en',
            'is_default' => 1,
            'is_inbound_default' => 1,
            'inbound_route_priority' => 0,
            'inbound_keywords_text' => "fallback-company",
            'db_mode' => 'shared',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $specialTenantId = DB::table('saas_tenants')->insertGetId([
            'slug' => 'special-company',
            'name' => 'Special Company',
            'status' => 'active',
            'timezone' => 'Asia/Dubai',
            'locale' => 'en',
            'is_default' => 0,
            'is_inbound_default' => 0,
            'inbound_route_priority' => 10,
            'inbound_keywords_text' => "rizwan\npractice trip",
            'db_mode' => 'shared',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $router = app(TenantRoutingService::class);

        $matchedTenantId = $router->resolveTenantId(
            ['metadata' => ['phone_number_id' => 'shared-123']],
            ['text' => ['body' => 'hello Rizwan, I need a class schedule']],
            'shared-123'
        );

        $this->assertSame($specialTenantId, $matchedTenantId);
    }
}
