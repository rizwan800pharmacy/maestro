<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportLeadIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_replayed_support_lead_uses_the_original_record(): void
    {
        config()->set('services.support.integration_token', 'test-token');
        User::factory()->create();
        $headers = ['X-Support-Integration-Token' => 'test-token'];
        $body = ['phone' => '+971500000000', 'message' => 'Warehouse enquiry', 'integration_key' => 'support:tenant-1:conversation-123'];
        $first = $this->postJson('/api/v1/integrations/support/leads', $body, $headers)->assertCreated();
        $second = $this->postJson('/api/v1/integrations/support/leads', $body, $headers)->assertOk();
        $this->assertSame($first->json('data.lead_id'), $second->json('data.lead_id'));
        $this->assertDatabaseCount('crm_leads', 1);
        $this->assertDatabaseHas('crm_leads', ['public_id' => $first->json('data.lead_id'), 'consent_text' => null, 'consented_at' => null]);
    }
}
