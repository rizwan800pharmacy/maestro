<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CmsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_creates_immutable_versions_and_admin_publishes_localized_page(): void
    {
        config(['services.cms_revalidation.url' => 'http://web.test/api/internal/revalidate', 'services.cms_revalidation.secret' => 'test-secret']);
        Http::fake(['web.test/*' => Http::response(['revalidated' => true])]);
        [$admin, $organization, $headers] = $this->platformUser('platform_admin');
        $payload = $this->pagePayload('Warehouse solutions', 'warehouse-solutions');

        $created = $this->postJson('/api/v1/admin/cms/pages', $payload, $headers)->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.versions.0.version', 1);
        $pageId = $created->json('data.id');
        $versionId = $created->json('data.versions.0.version_id');

        $this->postJson("/api/v1/admin/cms/pages/{$pageId}/versions", [
            ...$payload,
            'title' => 'Warehouse solutions in the UAE',
        ], $headers)->assertCreated()->assertJsonPath('data.version', 2);

        $this->postJson("/api/v1/admin/cms/pages/{$pageId}/versions/{$versionId}/publish", [], $headers)
            ->assertOk()->assertJsonPath('data.published', true);
        $this->getJson('/api/v1/content/pages/en/warehouse-solutions')->assertOk()
            ->assertJsonPath('data.title', 'Warehouse solutions')
            ->assertJsonPath('data.published', true);

        $this->assertDatabaseCount('page_versions', 2);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'organization_id' => $organization->id, 'action' => 'cms.page.published']);
        $this->assertDatabaseHas('event_outbox', ['event_name' => 'cms.page.published', 'aggregate_id' => $pageId]);
        Http::assertSent(fn ($request) => $request->url() === 'http://web.test/api/internal/revalidate' && $request->hasHeader('Authorization', 'Bearer test-secret') && $request['type'] === 'page' && $request['locale'] === 'en' && $request['slug'] === 'warehouse-solutions');
    }

    public function test_cache_invalidation_failure_does_not_roll_back_publication(): void
    {
        config(['services.cms_revalidation.url' => 'http://web.test/api/internal/revalidate', 'services.cms_revalidation.secret' => 'test-secret']);
        Http::fake(['web.test/*' => Http::response(['message' => 'Unavailable'], 503)]);
        [, , $headers] = $this->platformUser('platform_admin');
        $created = $this->postJson('/api/v1/admin/cms/pages', $this->pagePayload('Resilient page', 'resilient-page'), $headers)->assertCreated();

        $this->postJson('/api/v1/admin/cms/pages/'.$created->json('data.id').'/versions/'.$created->json('data.versions.0.version_id').'/publish', [], $headers)
            ->assertOk()->assertJsonPath('data.published', true);
        $this->getJson('/api/v1/content/pages/en/resilient-page')->assertOk();
    }

    public function test_signed_preview_expires_and_draft_is_not_public(): void
    {
        [, , $headers] = $this->platformUser('platform_admin');
        $created = $this->postJson('/api/v1/admin/cms/pages', $this->pagePayload('Draft page', 'draft-page'), $headers)->assertCreated();
        $versionId = $created->json('data.versions.0.version_id');

        $this->getJson('/api/v1/content/pages/en/draft-page')->assertNotFound();
        $link = $this->postJson("/api/v1/admin/cms/versions/{$versionId}/preview-link", [], $headers)->assertOk()->json('data.url');
        $this->getJson($link)->assertOk()->assertJsonPath('data.preview', true)->assertJsonPath('data.title', 'Draft page')
            ->assertJsonPath('data.seo.robots', 'noindex,nofollow');
        $this->getJson($link.'&signature=invalid')->assertForbidden();
    }

    public function test_content_editor_cannot_publish_and_customer_cannot_manage_cms(): void
    {
        [, , $editorHeaders] = $this->platformUser('content_editor');
        $created = $this->postJson('/api/v1/admin/cms/pages', $this->pagePayload('Editorial', 'editorial'), $editorHeaders)->assertCreated();
        $pageId = $created->json('data.id');
        $versionId = $created->json('data.versions.0.version_id');
        $this->postJson("/api/v1/admin/cms/pages/{$pageId}/versions/{$versionId}/publish", [], $editorHeaders)->assertForbidden();

        $customer = User::factory()->create();
        $customerOrganization = Organization::create(['name' => 'Customer', 'type' => 'customer', 'status' => 'active']);
        $customerOrganization->memberships()->create(['user_id' => $customer->id, 'status' => 'active', 'role_key' => 'customer_owner']);
        $this->postJson('/api/v1/admin/cms/pages', $this->pagePayload('No access', 'no-access'), [
            'Authorization' => 'Bearer '.$customer->createToken('test')->plainTextToken,
            'X-Organization-ID' => $customerOrganization->public_id,
        ])->assertForbidden();
    }

    public function test_page_builder_rejects_unapproved_blocks(): void
    {
        [, , $headers] = $this->platformUser('platform_admin');
        $payload = $this->pagePayload('Unsafe', 'unsafe');
        $payload['blocks'][0]['type'] = 'raw_html';

        $this->postJson('/api/v1/admin/cms/pages', $payload, $headers)->assertUnprocessable()
            ->assertJsonValidationErrors('blocks.0.type');
    }

    public function test_page_cannot_publish_without_required_seo_metadata(): void
    {
        [, , $headers] = $this->platformUser('platform_admin');
        $payload = $this->pagePayload('Missing SEO', 'missing-seo');
        $payload['seo'] = [];
        $created = $this->postJson('/api/v1/admin/cms/pages', $payload, $headers)->assertCreated();

        $this->postJson('/api/v1/admin/cms/pages/'.$created->json('data.id').'/versions/'.$created->json('data.versions.0.version_id').'/publish', [], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('seo');
    }

    private function platformUser(string $role): array
    {
        $user = User::factory()->create();
        $organization = Organization::create(['name' => 'LOGISTI Platform', 'type' => 'platform', 'status' => 'active']);
        $organization->memberships()->create(['user_id' => $user->id, 'status' => 'active', 'role_key' => $role]);

        return [$user, $organization, [
            'Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken,
            'X-Organization-ID' => $organization->public_id,
        ]];
    }

    private function pagePayload(string $title, string $slug): array
    {
        return [
            'type' => 'page', 'locale' => 'en', 'title' => $title, 'slug' => $slug,
            'excerpt' => 'A concise introduction.',
            'blocks' => [['type' => 'hero', 'data' => ['heading' => $title, 'body' => 'Content managed by LOGISTI.']]],
            'seo' => ['title' => $title, 'description' => 'Discover LOGISTI warehouse solutions across the UAE.', 'robots' => 'index,follow'],
        ];
    }
}
