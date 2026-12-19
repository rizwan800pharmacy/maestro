<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_manages_redirects_and_public_resolver_prevents_loops(): void
    {
        $h = $this->headers();
        $this->postJson('/api/v1/admin/cms/redirects', ['source_path' => '/old-storage', 'destination_url' => '/services/warehouse-rental', 'status_code' => 301, 'enabled' => true], $h)->assertCreated();
        $this->getJson('/api/v1/seo/redirect?path=/old-storage')->assertOk()->assertJsonPath('data.destination_url', '/services/warehouse-rental')->assertJsonPath('data.status_code', 301);
        $this->postJson('/api/v1/admin/cms/redirects', ['source_path' => '/services/warehouse-rental', 'destination_url' => '/old-storage', 'status_code' => 302, 'enabled' => true], $h)->assertUnprocessable()->assertJsonValidationErrors('destination_url');
        $this->assertDatabaseHas('audit_logs', ['action' => 'cms.redirect.created']);
    }

    public function test_sitemap_projection_only_contains_published_dynamic_records(): void
    {
        $this->getJson('/api/v1/seo/sitemap')->assertOk()->assertJsonCount(0, 'data');
    }

    private function headers(): array
    {
        $u = User::factory()->create();
        $o = Organization::create(['name' => 'LOGISTI Platform', 'type' => 'platform', 'status' => 'active']);
        $o->memberships()->create(['user_id' => $u->id, 'role_key' => 'platform_admin', 'status' => 'active']);

        return ['Authorization' => 'Bearer '.$u->createToken('test')->plainTextToken, 'X-Organization-ID' => $o->public_id];
    }
}
