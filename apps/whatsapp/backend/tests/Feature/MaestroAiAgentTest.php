<?php
namespace Tests\Feature;
use App\Jobs\HandleLogistiDepartmentAiReply;
use App\Models\SaasTenant;
use App\Services\Tenancy\TenantContext;
use App\Services\WhatsAppService;
use Database\Seeders\MaestroRentalDepartmentsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class MaestroAiAgentTest extends TestCase {
 use RefreshDatabase;
 public function test_rental_sales_uses_the_configured_agent_without_the_warehouse_workflow():void {
  config(['services.rental_demo'=>true,'services.logisti.identity_url'=>'http://rental-api','services.logisti.integration_token'=>'test-token']);
  $this->seed(MaestroRentalDepartmentsSeeder::class);$tenant=SaasTenant::where('is_default',true)->firstOrFail();app(TenantContext::class)->setTenant($tenant);
  $department=DB::table('departments')->where('tenant_id',$tenant->id)->where('slug','sales')->first();DB::table('departments')->where('id',$department->id)->update(['logisti_ai_agent_id'=>23]);
  $contact=DB::table('contacts')->insertGetId(['tenant_id'=>$tenant->id,'wa_id'=>'971500000999','phone_e164'=>'971500000999','name'=>'Demo','created_at'=>now(),'updated_at'=>now()]);
  $conv=DB::table('conversations')->insertGetId(['tenant_id'=>$tenant->id,'contact_id'=>$contact,'department_id'=>$department->id,'awaiting_dept'=>false,'status'=>'open','conversation_language'=>'en','created_at'=>now(),'updated_at'=>now()]);
  Http::fake(['http://rental-api/api/v1/integrations/support/ai-reply'=>Http::response(['data'=>['reply'=>'What dates do you need the car?']],200)]);
  $wa=\Mockery::mock(WhatsAppService::class);$wa->shouldReceive('sendText')->once()->with('971500000999','What dates do you need the car?');$this->app->instance(WhatsAppService::class,$wa);
  app()->call([new HandleLogistiDepartmentAiReply($conv,$contact,23,'I need a car'),'handle']);
  Http::assertSent(fn($request)=>$request['agent_id']===23 && !isset($request['workflow_context']));
  $this->assertDatabaseHas('messages',['conversation_id'=>$conv,'body'=>'What dates do you need the car?']);
 }
 public function test_booking_intent_requests_documents_in_the_customer_language():void {
  config(['services.rental_demo'=>true,'services.rental_document_collection'=>true,'services.logisti.identity_url'=>'http://rental-api','services.logisti.integration_token'=>'test-token']);
  $this->seed(MaestroRentalDepartmentsSeeder::class);$tenant=SaasTenant::where('is_default',true)->firstOrFail();app(TenantContext::class)->setTenant($tenant);
  $department=DB::table('departments')->where('tenant_id',$tenant->id)->where('slug','sales')->first();DB::table('departments')->where('id',$department->id)->update(['logisti_ai_agent_id'=>23]);
  $contact=DB::table('contacts')->insertGetId(['tenant_id'=>$tenant->id,'wa_id'=>'971500000998','phone_e164'=>'971500000998','name'=>'Demo','created_at'=>now(),'updated_at'=>now()]);
  $conv=DB::table('conversations')->insertGetId(['tenant_id'=>$tenant->id,'contact_id'=>$contact,'department_id'=>$department->id,'awaiting_dept'=>false,'status'=>'open','conversation_language'=>'en','created_at'=>now(),'updated_at'=>now()]);
  $wa=\Mockery::mock(WhatsAppService::class);$wa->shouldReceive('sendText')->once()->withArgs(fn($to,$text)=>$to==='971500000998' && str_contains($text,'driving licence') && str_contains($text,'visa where applicable'));$this->app->instance(WhatsAppService::class,$wa);
  app()->call([new HandleLogistiDepartmentAiReply($conv,$contact,23,'I would like to book a car'),'handle']);
  $this->assertDatabaseHas('rental_document_requests',['conversation_id'=>$conv,'tenant_id'=>$tenant->id]);
 }
}
