<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CmsPostAndMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_uses_revision_engine_and_public_editorial_routes(): void
    {
        $headers = $this->platformHeaders('platform_admin');
        $payload = [
            'locale' => 'en', 'title' => 'Warehouse planning guide', 'slug' => 'warehouse-planning-guide',
            'excerpt' => 'How to plan storage capacity.',
            'blocks' => [['type' => 'rich_text', 'data' => ['content' => 'Start with the inventory profile.']]],
            'seo' => ['title' => 'Warehouse planning guide', 'description' => 'Plan warehouse capacity and storage requirements.', 'robots' => 'index,follow'],
        ];
        $created = $this->postJson('/api/v1/admin/cms/posts', $payload, $headers)->assertCreated()
            ->assertJsonPath('data.type', 'post');

        $this->postJson('/api/v1/admin/cms/pages/'.$created->json('data.id').'/versions/'.$created->json('data.versions.0.version_id').'/publish', [], $headers)
            ->assertOk();
        $this->getJson('/api/v1/content/posts/en')->assertOk()->assertJsonPath('data.0.title', 'Warehouse planning guide');
        $this->getJson('/api/v1/content/posts/en/warehouse-planning-guide')->assertOk()->assertJsonPath('data.published', true);
        $this->getJson('/api/v1/content/pages/en/warehouse-planning-guide')->assertNotFound();
        $this->assertDatabaseHas('event_outbox', ['event_name' => 'cms.post.published']);
    }

    public function test_authorized_editor_uploads_governed_media(): void
    {
        Storage::fake(config('filesystems.default'));
        $headers = $this->platformHeaders('content_editor');
        $response = $this->post('/api/v1/admin/cms/media', [
            'file' => UploadedFile::fake()->create('warehouse.webp', 24, 'image/webp'),
            'alt_text' => 'Racked warehouse aisle in Dubai',
            'copyright_holder' => 'LOGISTI',
        ], $headers)->assertCreated()->assertJsonPath('data.mime_type', 'image/webp');

        $this->assertDatabaseHas('media_assets', ['public_id' => $response->json('data.id'), 'alt_text' => 'Racked warehouse aisle in Dubai']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'cms.media.uploaded']);
        $this->getJson('/api/v1/admin/cms/media', $headers)->assertOk()->assertJsonPath('data.0.original_name', 'warehouse.webp');
    }

    public function test_image_requires_alt_text_and_customer_cannot_upload(): void
    {
        Storage::fake(config('filesystems.default'));
        $editorHeaders = $this->platformHeaders('content_editor');
        $this->post('/api/v1/admin/cms/media', [
            'file' => UploadedFile::fake()->create('warehouse.png', 12, 'image/png'),
        ], $editorHeaders)->assertUnprocessable()->assertJsonValidationErrors('alt_text');

        $customer = User::factory()->create();
        $organization = Organization::create(['name' => 'Customer', 'type' => 'customer', 'status' => 'active']);
        $organization->memberships()->create(['user_id' => $customer->id, 'status' => 'active', 'role_key' => 'customer_owner']);
        $this->getJson('/api/v1/admin/cms/media', [
            'Authorization' => 'Bearer '.$customer->createToken('test')->plainTextToken,
            'X-Organization-ID' => $organization->public_id,
        ])->assertForbidden();
    }

    public function test_post_taxonomies_and_media_usage_are_tracked(): void
    {
        Storage::fake(config('filesystems.default'));
        $headers = $this->platformHeaders('platform_admin');
        $category = $this->postJson('/api/v1/admin/cms/categories', ['name' => 'Warehousing', 'slug' => 'warehousing'], $headers)->assertCreated()->json('data.public_id');
        $tag = $this->postJson('/api/v1/admin/cms/tags', ['name' => 'Dubai', 'slug' => 'dubai'], $headers)->assertCreated()->json('data.public_id');
        $media = $this->post('/api/v1/admin/cms/media', ['file' => UploadedFile::fake()->create('guide.webp', 24, 'image/webp'), 'alt_text' => 'Warehouse planning'], $headers)->assertCreated()->json('data.id');

        $post = $this->postJson('/api/v1/admin/cms/posts', [
            'locale' => 'en', 'title' => 'Dubai warehouse guide', 'slug' => 'dubai-warehouse-guide', 'excerpt' => 'Plan warehouse space.',
            'blocks' => [['type' => 'image_text', 'data' => ['heading' => 'Plan ahead', 'media_id' => $media]]],
            'seo' => ['title' => 'Dubai warehouse guide', 'description' => 'A practical guide to warehouse planning in Dubai.', 'robots' => 'index,follow'],
            'category_ids' => [$category], 'tag_ids' => [$tag],
        ], $headers)->assertCreated()->assertJsonPath('data.categories.0.slug', 'warehousing')->assertJsonPath('data.tags.0.slug', 'dubai');

        $this->assertDatabaseHas('media_usages', ['resource_type' => 'page_version', 'resource_id' => (string) $post->json('data.versions.0.version_id')]);
        $this->getJson('/api/v1/admin/cms/media', $headers)->assertOk()->assertJsonPath('data.0.usage_count', 1);
        $this->getJson('/api/v1/admin/cms/taxonomies', $headers)->assertOk()->assertJsonPath('data.categories.0.pages_count', 1)->assertJsonPath('data.tags.0.pages_count', 1);
    }

    private function platformHeaders(string $role): array
    {
        $user = User::factory()->create();
        $organization = Organization::create(['name' => 'LOGISTI Platform', 'type' => 'platform', 'status' => 'active']);
        $organization->memberships()->create(['user_id' => $user->id, 'status' => 'active', 'role_key' => $role]);

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken, 'X-Organization-ID' => $organization->public_id, 'Accept' => 'application/json'];
    }
}
