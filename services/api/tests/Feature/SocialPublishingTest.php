<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocialPublishingTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_links_can_be_edited_but_approved_posts_are_locked(): void
    {
        $headers = $this->headers();
        $account = $this->postJson('/api/v1/admin/social/accounts', ['provider' => 'facebook', 'name' => 'FB', 'provider_account_id' => 'page-1', 'credential_reference' => 'env:META_TOKEN'], $headers)->json('data.public_id');
        $post = $this->postJson('/api/v1/admin/social/posts', ['title' => 'Draft', 'variants' => [['account_id' => $account, 'body' => 'Hello']]], $headers)->json('data.public_id');
        $options = ['link_url' => 'https://example.test/warehouses', 'whatsapp_cta_enabled' => true, 'whatsapp_cta_message' => 'Hello!', 'whatsapp_cta_phone' => '15551740914'];
        $this->patchJson("/api/v1/admin/social/posts/{$post}", $options, $headers)->assertOk()->assertJsonPath('data.variants.0.link_url', $options['link_url'])->assertJsonPath('data.whatsapp_cta_enabled', true);
        $this->postJson("/api/v1/admin/social/posts/{$post}/approve", [], $headers)->assertOk();
        $this->patchJson("/api/v1/admin/social/posts/{$post}", $options, $headers)->assertUnprocessable();
    }

    public function test_admin_creates_approves_schedules_and_demo_publishes_social_post(): void
    {
        $headers = $this->headers();
        $account = $this->postJson('/api/v1/admin/social/accounts', ['provider' => 'linkedin', 'name' => 'LOGISTI LinkedIn', 'provider_account_id' => 'company-1', 'credential_reference' => 'vault:social/linkedin'], $headers)->assertCreated();
        $post = $this->postJson('/api/v1/admin/social/posts', ['title' => 'Warehouse guide campaign', 'variants' => [['account_id' => $account->json('data.public_id'), 'body' => 'Read our warehouse planning guide.', 'link_url' => 'https://logisti.ae/blog/en/warehouse-guide']]], $headers)->assertCreated()->assertJsonPath('data.status', 'draft');
        $id = $post->json('data.public_id');
        $this->postJson("/api/v1/admin/social/posts/{$id}/approve", [], $headers)->assertOk()->assertJsonPath('data.status', 'approved');
        $this->postJson("/api/v1/admin/social/posts/{$id}/schedule", ['scheduled_at' => now()->addHour()->toIso8601String()], $headers)->assertOk()->assertJsonPath('data.status', 'scheduled');
        $this->postJson("/api/v1/admin/social/posts/{$id}/publish", [], $headers)->assertOk()->assertJsonPath('data.status', 'published')->assertJsonPath('data.variants.0.status', 'published');
        $this->assertDatabaseHas('social_publish_attempts', ['status' => 'simulated', 'attempt' => 1]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'social.post.published']);
    }

    public function test_live_social_publish_requires_official_provider_connection(): void
    {
        config(['rental.social_live' => true]);
        $headers = $this->headers();
        $flags = PlatformSetting::query()->where('group', 'features')->where('key', 'flags')->firstOrFail();
        $flags->update(['value' => [...$flags->value, 'demo_mode' => false]]);
        $account = $this->postJson('/api/v1/admin/social/accounts', ['provider' => 'facebook', 'name' => 'LOGISTI Facebook', 'provider_account_id' => 'page-1', 'credential_reference' => 'env:META_TOKEN'], $headers)->assertCreated();
        $post = $this->postJson('/api/v1/admin/social/posts', ['title' => 'Campaign', 'variants' => [['account_id' => $account->json('data.public_id'), 'body' => 'Campaign update.']]], $headers)->assertCreated();
        $id = $post->json('data.public_id');
        $this->postJson("/api/v1/admin/social/posts/{$id}/approve", [], $headers)->assertOk();
        $this->postJson("/api/v1/admin/social/posts/{$id}/publish", [], $headers)->assertUnprocessable()->assertJsonValidationErrors('provider');
        $this->assertDatabaseHas('social_posts', ['public_id' => $id, 'status' => 'approved']);
    }

    public function test_scheduled_live_publishing_records_success_and_does_not_publish_twice(): void
    {
        config(['rental.social_live' => true]);
        $headers = $this->headers();
        $flags = PlatformSetting::where('group', 'features')->where('key', 'flags')->firstOrFail();
        $flags->update(['value' => [...$flags->value, 'demo_mode' => false]]);
        $account = $this->postJson('/api/v1/admin/social/accounts', ['provider' => 'facebook', 'name' => 'Facebook', 'provider_account_id' => 'page-1', 'credential_reference' => 'env:META_TOKEN'], $headers)->json('data.public_id');
        $post = $this->postJson('/api/v1/admin/social/posts', ['title' => 'Scheduled', 'variants' => [['account_id' => $account, 'body' => 'Hello']]], $headers)->json('data.public_id');
        $this->postJson("/api/v1/admin/social/posts/{$post}/approve", [], $headers)->assertOk();
        $this->postJson("/api/v1/admin/social/posts/{$post}/schedule", ['scheduled_at' => now()->addMinute()->toIso8601String()], $headers)->assertOk();
        \App\Models\SocialPost::where('public_id', $post)->update(['scheduled_at' => now()->subMinute()]);
        $publisher = \Mockery::mock(\App\Services\Social\MetaGraphPublisher::class);
        $publisher->shouldReceive('publish')->once()->andReturn(['id' => 'meta-post-1']);
        $this->app->instance(\App\Services\Social\MetaGraphPublisher::class, $publisher);
        $this->artisan('logisti:social:dispatch-scheduled')->assertSuccessful();
        $this->artisan('logisti:social:dispatch-scheduled')->assertSuccessful();
        $this->assertDatabaseHas('social_posts', ['public_id' => $post, 'status' => 'published']);
        $this->assertDatabaseHas('social_post_variants', ['provider_post_id' => 'meta-post-1', 'status' => 'published']);
        $this->assertDatabaseCount('social_publish_attempts', 1);
    }

    private function headers(): array
    {
        $user = User::factory()->create();
        $organization = Organization::create(['name' => 'LOGISTI Platform', 'type' => 'platform', 'status' => 'active']);
        $organization->memberships()->create(['user_id' => $user->id, 'role_key' => 'platform_admin', 'status' => 'active']);

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken, 'X-Organization-ID' => $organization->public_id];
    }
}
