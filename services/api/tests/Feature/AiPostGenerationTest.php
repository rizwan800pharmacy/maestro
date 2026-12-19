<?php

namespace Tests\Feature;

use App\Models\AiProvider;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiPostGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_editors_generate_reviewable_text_without_publishing_or_saving(): void
    {
        [$organization, $headers] = $this->headers();
        AiProvider::create(['organization_id' => $organization->id, 'name' => 'Test', 'provider' => 'ollama', 'model' => 'test-model', 'status' => 'active', 'is_default' => true, 'settings' => ['base_url' => 'http://ollama-test']]);
        Http::fake(['http://ollama-test/api/generate' => Http::response(['response' => 'Explore our warehouse options.'])]);
        $this->postJson('/api/v1/admin/marketing/posts/generate-draft', ['channel' => 'email', 'brief' => 'Warehouse options', 'persist' => false], $headers)->assertOk()->assertJsonPath('data.body', 'Explore our warehouse options.');
        $this->postJson('/api/v1/admin/social/posts/generate-draft', ['brief' => 'Warehouse options'], $headers)->assertOk()->assertJsonPath('data.body', 'Explore our warehouse options.');
        $this->assertDatabaseCount('marketing_posts', 0);
        $this->assertDatabaseCount('social_posts', 0);
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => str_contains($request['prompt'], 'Maestro Rent a Car vehicle rental') && ! str_contains($request['prompt'], 'warehouse/logistics'));
    }

    public function test_ai_unavailable_returns_an_error_without_creating_a_fake_draft(): void
    {
        [, $headers] = $this->headers();
        $this->postJson('/api/v1/admin/marketing/posts/generate-draft', ['channel' => 'social', 'brief' => 'Warehouse options'], $headers)->assertStatus(503);
        $this->assertDatabaseCount('marketing_posts', 0);
    }

    public function test_social_draft_carries_the_marketing_image_to_both_accounts_once(): void
    {
        [, $headers] = $this->headers();
        $user = User::first();
        $asset = \App\Models\MediaAsset::create(['disk' => 'public', 'path' => 'post.png', 'original_name' => 'post.png', 'mime_type' => 'image/png', 'size_bytes' => 1, 'sha256' => str_repeat('b', 64), 'uploaded_by' => $user->id]);
        $facebook = \App\Models\SocialAccount::create(['provider' => 'facebook', 'name' => 'FB', 'provider_account_id' => 'fb', 'credential_reference' => 'env:FB', 'status' => 'active', 'created_by' => $user->id]);
        $instagram = \App\Models\SocialAccount::create(['provider' => 'instagram', 'name' => 'IG', 'provider_account_id' => 'ig', 'credential_reference' => 'env:IG', 'status' => 'active', 'created_by' => $user->id]);
        $marketing = \App\Models\MarketingPost::create(['title' => 'Warehouse', 'channel' => 'social', 'body' => 'Warehouse content', 'status' => 'draft', 'media' => ['asset_id' => $asset->public_id], 'created_by' => $user->id]);
        $input = ['account_ids' => [$facebook->public_id, $instagram->public_id], 'link_url' => 'https://example.test/warehouse'];
        $first = $this->postJson('/api/v1/admin/marketing/posts/'.$marketing->public_id.'/social-draft', $input, $headers)->assertCreated();
        $second = $this->postJson('/api/v1/admin/marketing/posts/'.$marketing->public_id.'/social-draft', $input, $headers)->assertCreated();
        $this->assertSame($first->json('data.public_id'), $second->json('data.public_id'));
        $this->assertDatabaseCount('social_posts', 1);
        $this->assertDatabaseHas('social_post_variants', ['social_account_id' => $facebook->id, 'media_asset_id' => $asset->id]);
        $this->assertDatabaseHas('social_post_variants', ['social_account_id' => $instagram->id, 'media_asset_id' => $asset->id]);
    }

    public function test_uploaded_image_can_be_fetched_via_public_media_route(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $user = User::factory()->create();
        \Illuminate\Support\Facades\Storage::disk('public')->put('post.png', 'image-bytes');
        $asset = \App\Models\MediaAsset::create(['disk' => 'public', 'path' => 'post.png', 'original_name' => 'post.png', 'mime_type' => 'image/png', 'size_bytes' => 11, 'sha256' => str_repeat('c', 64), 'uploaded_by' => $user->id]);
        $this->get('/api/v1/media/'.$asset->public_id.'/file')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('/backend/api/v1/media/'.$asset->public_id.'/file', $asset->imageDeliveryUrl());
    }

    public function test_ai_generated_marketing_draft_keeps_the_selected_image(): void
    {
        [$organization, $headers] = $this->headers();
        $user = User::first();
        $asset = \App\Models\MediaAsset::create(['disk' => 'public', 'path' => 'post.png', 'original_name' => 'post.png', 'mime_type' => 'image/png', 'size_bytes' => 1, 'sha256' => str_repeat('d', 64), 'uploaded_by' => $user->id]);
        AiProvider::create(['organization_id' => $organization->id, 'name' => 'Test', 'provider' => 'ollama', 'model' => 'test-model', 'status' => 'active', 'is_default' => true, 'settings' => ['base_url' => 'http://ollama-test']]);
        Http::fake(['http://ollama-test/api/generate' => Http::response(['response' => 'Explore warehouse options.'])]);
        $response = $this->postJson('/api/v1/admin/marketing/posts/generate-draft', ['channel' => 'social', 'brief' => 'Warehouse options', 'media_id' => $asset->public_id], $headers)->assertCreated();
        $this->assertSame($asset->public_id, $response->json('data.media.asset_id'));
    }

    private function headers(): array
    {
        $user = User::factory()->create();
        $organization = Organization::create(['name' => 'Platform', 'type' => 'platform', 'status' => 'active']);
        $organization->memberships()->create(['user_id' => $user->id, 'role_key' => 'platform_admin', 'status' => 'active']);
        return [$organization, ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken, 'X-Organization-ID' => $organization->public_id]];
    }
}
