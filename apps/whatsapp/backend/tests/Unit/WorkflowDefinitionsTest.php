<?php

namespace Tests\Unit;

use App\Services\Logisti\WorkflowDefinitions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WorkflowDefinitionsTest extends TestCase
{
    public function test_fetches_the_active_saved_definition_using_the_server_integration_token(): void
    {
        config()->set('services.logisti.identity_url', 'http://logisti-test');
        config()->set('services.logisti.integration_token', 'test-token');
        Http::fake(['http://logisti-test/api/v1/integrations/support/workflows/whatsapp-logistics-intake' => Http::response(['data' => ['slug' => 'whatsapp-logistics-intake', 'definition' => ['nodes' => [['key' => 'whatsapp.ask_language']]]]])]);

        $result = app(WorkflowDefinitions::class)->active('whatsapp-logistics-intake');

        $this->assertSame('whatsapp.ask_language', $result['definition']['nodes'][0]['key']);
        Http::assertSent(fn (Request $request) => $request->hasHeader('X-Support-Integration-Token', 'test-token'));
    }

    public function test_rejects_invalid_identifiers_before_making_a_request(): void
    {
        Http::fake();
        $this->expectException(\RuntimeException::class);
        try {
            app(WorkflowDefinitions::class)->active('../other');
        } finally {
            Http::assertNothingSent();
        }
    }
}
