<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketingFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_social_link_visit_and_subsequent_form_lead_are_attributed(): void
    {
        $headers = $this->headers();
        $user = User::first();
        $campaign = \App\Models\MarketingCampaign::create(['name' => 'Cold storage', 'slug' => 'cold-storage', 'created_by' => $user->id]);
        $social = \App\Models\SocialPost::create(['title' => 'Cold storage offer', 'status' => 'published', 'created_by' => $user->id, 'whatsapp_cta_enabled' => true, 'whatsapp_cta_phone' => '15551740914', 'whatsapp_cta_message' => 'Hello']);
        \App\Models\MarketingPost::create(['title' => 'Campaign', 'channel' => 'social', 'body' => 'Test', 'status' => 'draft', 'campaign_id' => $campaign->id, 'created_by' => $user->id, 'media' => ['social_post_id' => $social->public_id]]);
        $event = ['post_id' => $social->public_id, 'event_id' => 'c564a091-7113-4df3-bd8e-ce3e70f04f98', 'source' => 'meta'];
        $visit = $this->postJson('/api/v1/social-visits', $event)->assertStatus(202);
        $this->assertStringContainsString('https://wa.me/15551740914?text=Hello', $visit->json('data.whatsapp_url'));
        $this->assertStringContainsString(rawurlencode('[LOGISTI:'.app(\App\Services\Social\PostReference::class)->token($social).']'), $visit->json('data.whatsapp_url'));
        $this->postJson('/api/v1/social-visits', $event)->assertStatus(202);
        $this->assertDatabaseCount('social_post_visits', 1);
        $this->assertDatabaseCount('crm_leads', 0);
        $this->getJson('/api/v1/admin/marketing/analytics', $headers)->assertOk()->assertJsonPath('data.summary.visits', 1)->assertJsonPath('data.campaigns.0.visits', 1)->assertJsonPath('data.social_posts.0.title', 'Cold storage offer');
        $this->postJson('/api/v1/admin/marketing/forms', ['name' => 'Contact', 'slug' => 'contact-test', 'status' => 'published', 'fields' => [['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true]], 'consent_text' => 'Contact consent', 'success_message' => 'Received'], $headers)->assertCreated();
        $lead = $this->postJson('/api/v1/forms/contact-test/submissions', ['name' => 'Test', 'phone' => '+971500000000', 'consent' => true, 'utm_source' => 'meta', 'utm_content' => $social->public_id])->assertCreated();
        $record = \App\Models\CrmLead::where('public_id', $lead->json('data.reference'))->firstOrFail();
        $this->assertSame($social->public_id, $record->attribution['social_post_public_id']);
        $this->assertSame($campaign->public_id, $record->attribution['campaign_id']);
        $this->getJson('/api/v1/admin/marketing/analytics', $headers)->assertOk()->assertJsonPath('data.campaigns.0.leads', 1);
    }

    public function test_published_form_captures_attributed_consent_lead(): void
    {
        $headers = $this->headers();
        $form = $this->postJson('/api/v1/admin/marketing/forms', ['name' => 'Warehouse enquiry', 'slug' => 'warehouse-enquiry', 'status' => 'published', 'fields' => [['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true], ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true]], 'consent_text' => 'I agree that LOGISTI may contact me about this enquiry.', 'success_message' => 'Thank you. We will contact you shortly.'], $headers)->assertCreated();
        $this->getJson('/api/v1/forms/warehouse-enquiry')->assertOk()->assertJsonPath('data.version', 1);
        $lead = $this->postJson('/api/v1/forms/warehouse-enquiry/submissions', ['name' => 'Maya Buyer', 'email' => 'maya@example.com', 'company' => 'Buyer LLC', 'message' => 'Need cold storage', 'consent' => true, 'utm_source' => 'linkedin', 'utm_campaign' => 'cold-chain', 'utm_content' => 'post-123', 'fbclid' => 'fb-test-click', 'referrer' => 'https://logisti.ae/services'])->assertCreated()->assertJsonPath('data.message', 'Thank you. We will contact you shortly.');
        $this->assertDatabaseHas('crm_leads', ['public_id' => $lead->json('data.reference'), 'email' => 'maya@example.com', 'consent_text' => 'I agree that LOGISTI may contact me about this enquiry.']);
        $this->assertDatabaseHas('event_outbox', ['event_name' => 'crm.lead.created']);
        $this->getJson('/api/v1/admin/crm/leads', $headers)->assertOk()->assertJsonPath('data.0.attribution.utm_source', 'linkedin')->assertJsonPath('data.0.attribution.utm_content', 'post-123')->assertJsonPath('data.0.attribution.fbclid', 'fb-test-click');
        $this->patchJson('/api/v1/admin/crm/leads/'.$lead->json('data.reference'), ['status' => 'qualified'], $headers)->assertOk()->assertJsonPath('data.status', 'qualified');
    }

    public function test_warehouse_enquiry_is_captured_and_included_in_analytics(): void
    {
        $headers = $this->headers();
        $supplier = Organization::create(['name' => 'Supplier', 'type' => 'supplier', 'status' => 'active']);
        $warehouse = \App\Models\Warehouse::create(['supplier_organization_id' => $supplier->id, 'reference' => 'WH-INTEREST', 'name' => 'Dubai Test Warehouse', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'ambient', 'total_capacity_sqm' => 1000, 'available_capacity_sqm' => 500, 'status' => 'published']);
        $this->postJson('/api/v1/admin/marketing/forms', ['name' => 'Contact', 'slug' => 'contact-test', 'status' => 'published', 'fields' => [['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true]], 'consent_text' => 'Contact consent', 'success_message' => 'Received'], $headers)->assertCreated();
        $payload = ['name' => 'Test', 'phone' => '+971500000000', 'consent' => true, 'warehouse_id' => $warehouse->public_id, 'data' => ['warehouse_name' => 'Forged']];
        $lead = $this->postJson('/api/v1/forms/contact-test/submissions', $payload)->assertCreated();
        $this->getJson('/api/v1/admin/crm/leads', $headers)->assertOk()->assertJsonPath('data.0.public_id', $lead->json('data.reference'))->assertJsonPath('data.0.data.warehouse_name', 'Dubai Test Warehouse')->assertJsonPath('data.0.data.warehouse_reference', 'WH-INTEREST');
        $this->getJson('/api/v1/admin/marketing/analytics', $headers)->assertOk()->assertJsonPath('data.summary.leads', 1)->assertJsonPath('data.summary.warehouse_interests', 1)->assertJsonPath('data.warehouse_interests.0.id', $warehouse->public_id)->assertJsonPath('data.warehouse_interests.0.leads', 1);
        $warehouse->update(['status' => 'draft']);
        $this->postJson('/api/v1/forms/contact-test/submissions', $payload)->assertUnprocessable()->assertJsonValidationErrors('warehouse_id');
    }

    public function test_form_requires_consent_and_contact_method(): void
    {
        $headers = $this->headers();
        $this->postJson('/api/v1/admin/marketing/forms', ['name' => 'Contact', 'slug' => 'contact-lead', 'status' => 'published', 'fields' => [['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true]], 'consent_text' => 'Contact consent v1', 'success_message' => 'Received.'], $headers)->assertCreated();
        $this->postJson('/api/v1/forms/contact-lead/submissions', ['name' => 'No Contact'])->assertUnprocessable()->assertJsonValidationErrors(['email', 'phone', 'consent']);
    }

    private function headers(): array
    {
        $user = User::factory()->create();
        $organization = Organization::create(['name' => 'LOGISTI Platform', 'type' => 'platform', 'status' => 'active']);
        $organization->memberships()->create(['user_id' => $user->id, 'role_key' => 'platform_admin', 'status' => 'active']);

        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken, 'X-Organization-ID' => $organization->public_id];
    }
}
