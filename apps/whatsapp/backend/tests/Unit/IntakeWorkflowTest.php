<?php

namespace Tests\Unit;

use App\Models\Contact;
use App\Models\Conversation;
use App\Services\Logisti\IntakeWorkflow;
use App\Services\Logisti\WorkflowDefinitions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IntakeWorkflowTest extends TestCase
{
    public function test_executes_saved_nodes_and_records_matching_context(): void
    {
        config()->set('services.logisti.identity_url', 'http://logisti-test');
        config()->set('services.logisti.integration_token', 'test-token');
        $definitions = \Mockery::mock(WorkflowDefinitions::class);
        $definitions->shouldReceive('active')->once()->andReturn(['trigger_type' => 'inbox.message.received', 'definition' => ['nodes' => array_map(fn ($key) => ['key' => $key], ['logisti.lookup_contact', 'ai.collect_requirements', 'warehouse.match', 'crm.create_lead'])]]);
        Http::fake([
            'http://logisti-test/api/v1/integrations/support/contact*' => Http::response(['meta' => ['matched' => true]]),
            'http://logisti-test/api/v1/warehouses*' => Http::response(['data' => [['id' => 'WH1', 'name' => 'Warehouse 1', 'city' => 'Dubai']]]),
            'http://logisti-test/api/v1/integrations/support/leads' => Http::response(['data' => ['lead_id' => 'lead-1']], 201),
            'http://logisti-test/api/v1/integrations/support/workflow-runs' => Http::response(['data' => ['id' => 1]], 201),
        ]);
        $builder = \Mockery::mock();
        $builder->shouldReceive('where')->once()->andReturnSelf();
        $builder->shouldReceive('first')->once()->andReturnNull();
        $builder->shouldReceive('updateOrInsert')->once()->andReturnTrue();
        DB::shouldReceive('table')->with('whatsapp_intake_workflow_states')->twice()->andReturn($builder);
        $conversation = new Conversation(); $conversation->id = 4; $conversation->tenant_id = 1;
        $contact = new Contact(); $contact->name = 'Demo'; $contact->phone_e164 = '+971500000000';

        $state = (new IntakeWorkflow($definitions))->process($conversation, $contact, 'Need 100 sqm in Dubai');

        $this->assertTrue($state['customer_matched']);
        $this->assertSame('Dubai', $state['location']);
        $this->assertSame(100.0, $state['quantity_sqm']);
        $this->assertSame('lead-1', $state['lead_id']);
        $this->assertSame('Warehouse 1', $state['warehouses'][0]['name']);
        Http::assertSentCount(4);
    }

    public function test_sales_workflow_creates_a_link_to_the_matched_warehouses(): void
    {
        config()->set('services.logisti.identity_url', 'http://logisti-test');
        config()->set('services.logisti.integration_token', 'test-token');
        $definitions = \Mockery::mock(WorkflowDefinitions::class);
        $definitions->shouldReceive('active')->once()->with('sales-warehouse-intake')->andReturn(['trigger_type' => 'inbox.message.received', 'definition' => ['nodes' => array_map(fn ($key) => ['key' => $key], ['ai.collect_requirements', 'warehouse.match', 'crm.create_lead', 'warehouse.create_share_link'])]]);
        Http::fake([
            'http://logisti-test/api/v1/warehouses*' => Http::response(['data' => [['id' => 'WH1', 'name' => 'Warehouse 1', 'city' => 'Dubai']]]),
            'http://logisti-test/api/v1/integrations/support/leads' => Http::response(['data' => ['lead_id' => 'lead-1']], 201),
            'http://logisti-test/api/v1/integrations/support/warehouse-shares' => Http::response(['data' => ['url' => 'https://example.test/share/warehouses?token=demo']], 201),
            'http://logisti-test/api/v1/integrations/support/workflow-runs' => Http::response(['data' => ['id' => 1]], 201),
        ]);
        $builder = \Mockery::mock();
        $builder->shouldReceive('where')->once()->andReturnSelf();
        $builder->shouldReceive('first')->once()->andReturnNull();
        $builder->shouldReceive('updateOrInsert')->once()->andReturnTrue();
        DB::shouldReceive('table')->with('whatsapp_intake_workflow_states')->twice()->andReturn($builder);
        $conversation = new Conversation(); $conversation->id = 4; $conversation->tenant_id = 1;
        $contact = new Contact(); $contact->name = 'Demo'; $contact->phone_e164 = '+971500000000';
        $state = (new IntakeWorkflow($definitions))->process($conversation, $contact, 'Need 100 sqm in Dubai [LOGISTI:01M8KSAV4J7W6FHS544VN4V8MG.0123456789abcdef]', 'sales-warehouse-intake', ['source_id' => 'provider-post-1', 'source_type' => 'post']);
        $this->assertSame('https://example.test/share/warehouses?token=demo', $state['share_url']);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/warehouse-shares') && $request['warehouse_ids'] === ['WH1'] && $request['lead_id'] === 'lead-1');
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/leads') && $request['attribution']['meta_referral']['source_id'] === 'provider-post-1');
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/leads') && $request['attribution']['social_post_token'] === '01M8KSAV4J7W6FHS544VN4V8MG.0123456789abcdef');
    }

    public function test_shared_location_finds_nearby_warehouses_before_area_is_known(): void
    {
        config()->set('services.logisti.identity_url', 'http://logisti-test');
        config()->set('services.logisti.integration_token', 'test-token');
        $definitions = \Mockery::mock(WorkflowDefinitions::class);
        $definitions->shouldReceive('active')->once()->andReturn(['trigger_type' => 'inbox.message.received', 'definition' => ['nodes' => array_map(fn ($key) => ['key' => $key], ['ai.collect_requirements', 'warehouse.match', 'crm.create_lead', 'warehouse.create_share_link'])]]);
        Http::fake([
            'http://logisti-test/api/v1/warehouses/nearby*' => Http::response(['data' => [['id' => 'WH1', 'name' => 'Near', 'city' => 'Dubai', 'distance_km' => 2.4]]]),
            'http://logisti-test/api/v1/integrations/support/leads' => Http::response(['data' => ['lead_id' => 'lead-1']]),
            'http://logisti-test/api/v1/integrations/support/warehouse-shares' => Http::response(['data' => ['url' => 'https://example.test/share']]),
            'http://logisti-test/api/v1/integrations/support/workflow-runs' => Http::response([]),
        ]);
        $builder = \Mockery::mock();
        $builder->shouldReceive('where')->once()->andReturnSelf();
        $builder->shouldReceive('first')->once()->andReturnNull();
        $builder->shouldReceive('updateOrInsert')->once()->andReturnTrue();
        DB::shouldReceive('table')->with('whatsapp_intake_workflow_states')->twice()->andReturn($builder);
        $conversation = new Conversation(); $conversation->id = 4; $conversation->tenant_id = 1;
        $contact = new Contact(); $contact->name = 'Demo'; $contact->phone_e164 = '+971500000000';
        $state = (new IntakeWorkflow($definitions))->process($conversation, $contact, 'Shared a location', 'sales-warehouse-intake', null, ['lat' => 25, 'lng' => 55]);
        $this->assertSame('waiting', $state['status']);
        $this->assertSame('Near', $state['warehouses'][0]['name']);
        $this->assertSame('https://example.test/share', $state['share_url']);
        $this->assertArrayNotHasKey('latitude', $state);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/warehouses/nearby') && $request['latitude'] == 25 && $request['longitude'] == 55);
    }

    public function test_no_catalogue_matches_clears_previous_selection_link(): void
    {
        config()->set('services.logisti.identity_url', 'http://logisti-test');
        config()->set('services.logisti.integration_token', 'test-token');
        $definitions = \Mockery::mock(WorkflowDefinitions::class);
        $definitions->shouldReceive('active')->once()->andReturn(['trigger_type'=>'inbox.message.received','definition'=>['nodes'=>[['key'=>'ai.collect_requirements'],['key'=>'warehouse.match'],['key'=>'warehouse.create_share_link']]]]);
        Http::fake(['http://logisti-test/api/v1/warehouses*'=>Http::response(['data'=>[]]), 'http://logisti-test/api/v1/integrations/support/workflow-runs'=>Http::response([])]);
        $builder = \Mockery::mock();
        $builder->shouldReceive('where')->once()->andReturnSelf();
        $builder->shouldReceive('first')->once()->andReturn((object) ['state'=>json_encode(['location'=>'Dubai','quantity_sqm'=>100,'lead_id'=>'lead','warehouses'=>[['id'=>'OLD','name'=>'Old']], 'share_url'=>'https://example.test/old','share_selection'=>'old']), 'created_at'=>now()]);
        $builder->shouldReceive('updateOrInsert')->once()->andReturnTrue();
        DB::shouldReceive('table')->with('whatsapp_intake_workflow_states')->twice()->andReturn($builder);
        $conversation = new Conversation(); $conversation->id = 4; $conversation->tenant_id = 1;
        $contact = new Contact(); $contact->phone_e164 = '+971500000000';
        $state = (new IntakeWorkflow($definitions))->process($conversation,$contact,'Need 100 sqm in Sharjah','sales-warehouse-intake');
        $this->assertSame('Sharjah', $state['location']);
        $this->assertSame([], $state['warehouses']);
        $this->assertArrayNotHasKey('share_url', $state);
    }

    public function test_department_message_workflow_is_used_and_other_triggers_keep_the_intake_flow(): void
    {
        $definitions = \Mockery::mock(WorkflowDefinitions::class);
        $definitions->shouldReceive('active')->once()->with('sales-warehouse-intake')->andReturn(['trigger_type' => 'inbox.message.received']);
        $definitions->shouldReceive('active')->once()->with('booking-approval-and-payment')->andReturn(['trigger_type' => 'booking.requested']);
        $workflow = new IntakeWorkflow($definitions);
        $this->assertSame('sales-warehouse-intake', $workflow->forDepartment('sales-warehouse-intake'));
        $this->assertSame('whatsapp-logistics-intake', $workflow->forDepartment('booking-approval-and-payment'));
    }

    public function test_unknown_nodes_are_rejected_before_any_actions(): void
    {
        $definitions = \Mockery::mock(WorkflowDefinitions::class);
        $definitions->shouldReceive('active')->once()->andReturn(['trigger_type' => 'inbox.message.received', 'definition' => ['nodes' => [['key' => 'unsupported.action']]]]);
        Http::fake();
        $this->expectException(\RuntimeException::class);
        try { (new IntakeWorkflow($definitions))->process(new Conversation(), new Contact(), 'test'); }
        finally { Http::assertNothingSent(); }
    }
}
