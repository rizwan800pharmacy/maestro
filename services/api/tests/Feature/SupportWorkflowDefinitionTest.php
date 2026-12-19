<?php

namespace Tests\Feature;

use App\Models\AutomationWorkflow;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportWorkflowDefinitionTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_post_reference_connects_whatsapp_lead_to_post_and_campaign(): void
    {
        config()->set('services.support.integration_token', 'test-integration-token');
        $user = \App\Models\User::factory()->create();
        $campaign = \App\Models\MarketingCampaign::create(['name' => 'Dubai', 'slug' => 'dubai', 'created_by' => $user->id]);
        $post = \App\Models\SocialPost::create(['title' => 'Cold storage post', 'created_by' => $user->id]);
        \App\Models\MarketingPost::create(['title' => 'Cold storage', 'channel' => 'social', 'body' => 'Test', 'campaign_id' => $campaign->id, 'status' => 'draft', 'created_by' => $user->id, 'media' => ['social_post_id' => $post->public_id]]);
        $token = app(\App\Services\Social\PostReference::class)->token($post);
        $headers = ['X-Support-Integration-Token' => 'test-integration-token'];
        $response = $this->postJson('/api/v1/integrations/support/leads', ['phone' => '+971500000001', 'attribution' => ['social_post_token' => $token]], $headers)->assertCreated();
        $lead = \App\Models\CrmLead::where('public_id', $response->json('data.lead_id'))->firstOrFail();
        $this->assertSame($post->public_id, $lead->attribution['social_post_public_id']);
        $this->assertSame('Cold storage post', $lead->attribution['social_post_title']);
        $this->assertSame($campaign->public_id, $lead->attribution['campaign_id']);
        $bad = $this->postJson('/api/v1/integrations/support/leads', ['phone' => '+971500000002', 'attribution' => ['social_post_token' => $post->public_id.'.0000000000000000']], $headers)->assertCreated();
        $unmatched = \App\Models\CrmLead::where('public_id', $bad->json('data.lead_id'))->firstOrFail();
        $this->assertArrayNotHasKey('social_post_public_id', $unmatched->attribution);
        $existing = $this->postJson('/api/v1/integrations/support/leads', ['phone' => '+971500000003', 'integration_key' => 'existing-chat'], $headers)->assertCreated();
        $this->postJson('/api/v1/integrations/support/leads', ['phone' => '+971500000003', 'integration_key' => 'existing-chat', 'attribution' => ['social_post_token' => $token]], $headers)->assertOk()->assertJsonPath('data.lead_id', $existing->json('data.lead_id'));
        $updated = \App\Models\CrmLead::where('public_id', $existing->json('data.lead_id'))->firstOrFail();
        $this->assertSame($campaign->public_id, $updated->attribution['campaign_id']);
    }

    public function test_meta_referral_links_only_a_known_published_post_to_its_campaign(): void
    {
        config()->set('services.support.integration_token', 'test-integration-token');
        $user = \App\Models\User::factory()->create();
        $campaign = \App\Models\MarketingCampaign::create(['name' => 'Dubai', 'slug' => 'dubai', 'created_by' => $user->id]);
        $account = \App\Models\SocialAccount::create(['provider' => 'facebook', 'name' => 'Page', 'credential_reference' => 'env:TEST', 'created_by' => $user->id]);
        $post = \App\Models\SocialPost::create(['title' => 'Post', 'created_by' => $user->id]);
        $post->variants()->create(['social_account_id' => $account->id, 'body' => 'Post', 'link_url' => 'https://example.test/?utm_campaign=dubai', 'provider_post_id' => 'provider-post-1', 'status' => 'published']);
        $headers = ['X-Support-Integration-Token' => 'test-integration-token'];
        $response = $this->postJson('/api/v1/integrations/support/leads', ['phone' => '+971500000001', 'integration_key' => 'referral-test', 'attribution' => ['meta_referral' => ['source_id' => 'provider-post-1', 'source_type' => 'post']]], $headers)->assertCreated();
        $lead = \App\Models\CrmLead::where('public_id', $response->json('data.lead_id'))->firstOrFail();
        $this->assertSame($campaign->public_id, $lead->attribution['campaign_id']);
        $this->assertSame('dubai', $lead->attribution['campaign']);
        $other = $this->postJson('/api/v1/integrations/support/leads', ['phone' => '+971500000002', 'attribution' => ['meta_referral' => ['source_id' => 'unknown', 'source_type' => 'ad']]], $headers)->assertCreated();
        $unknown = \App\Models\CrmLead::where('public_id', $other->json('data.lead_id'))->firstOrFail();
        $this->assertArrayNotHasKey('campaign_id', $unknown->attribution);
    }

    public function test_workflow_runs_are_recorded_once_for_each_external_key(): void
    {
        config()->set('services.support.integration_token', 'test-integration-token');
        $platform = Organization::create(['name' => 'Platform', 'type' => 'platform', 'status' => 'active']);
        AutomationWorkflow::create(['organization_id' => $platform->id, 'name' => 'Intake', 'slug' => 'whatsapp-intake', 'status' => 'active', 'trigger_type' => 'inbox.message.received', 'definition' => ['nodes' => []]]);
        $headers = ['X-Support-Integration-Token' => 'test-integration-token'];
        $body = ['workflow_slug' => 'whatsapp-intake', 'external_key' => 'test-run-1', 'output' => ['location' => 'Dubai', 'quantity_sqm' => 100]];
        $first = $this->postJson('/api/v1/integrations/support/workflow-runs', $body, $headers)->assertCreated();
        $second = $this->postJson('/api/v1/integrations/support/workflow-runs', $body, $headers)->assertOk();
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertDatabaseCount('automation_workflow_runs', 1);
    }

    public function test_support_can_retrieve_only_an_active_platform_workflow_with_the_integration_token(): void
    {
        config()->set('services.support.integration_token', 'test-integration-token');
        $platform = Organization::create(['name' => 'Platform', 'type' => 'platform', 'status' => 'active']);
        $partner = Organization::create(['name' => 'Partner', 'type' => 'supplier', 'status' => 'active']);
        AutomationWorkflow::create(['organization_id' => $platform->id, 'name' => 'Intake', 'slug' => 'whatsapp-intake', 'status' => 'active', 'trigger_type' => 'inbox.message.received', 'definition' => ['nodes' => [['key' => 'whatsapp.ask_language']], 'edges' => []]]);
        AutomationWorkflow::create(['organization_id' => $platform->id, 'name' => 'Disabled', 'slug' => 'disabled', 'status' => 'disabled', 'trigger_type' => 'inbox.message.received', 'definition' => ['nodes' => []]]);
        AutomationWorkflow::create(['organization_id' => $partner->id, 'name' => 'Private', 'slug' => 'private', 'status' => 'active', 'trigger_type' => 'inbox.message.received', 'definition' => ['nodes' => []]]);

        $this->getJson('/api/v1/integrations/support/workflows/whatsapp-intake')->assertUnauthorized();
        $headers = ['X-Support-Integration-Token' => 'test-integration-token'];
        $this->getJson('/api/v1/integrations/support/workflows/whatsapp-intake', $headers)->assertOk()->assertJsonPath('data.definition.nodes.0.key', 'whatsapp.ask_language');
        $this->getJson('/api/v1/integrations/support/workflows/disabled', $headers)->assertNotFound();
        $this->getJson('/api/v1/integrations/support/workflows/private', $headers)->assertNotFound();
    }
}
