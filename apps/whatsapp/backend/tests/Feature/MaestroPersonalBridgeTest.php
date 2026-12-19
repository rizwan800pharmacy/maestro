<?php
namespace Tests\Feature;
use App\Http\Controllers\WaWebhookController;
use App\Models\SaasTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class MaestroPersonalBridgeTest extends TestCase {
 use RefreshDatabase;
 public function test_incoming_customer_message_is_forwarded_with_reference_to_assigned_agent():void {
  $tenant=SaasTenant::where('is_default',true)->firstOrFail()->id;
  app(\App\Services\Tenancy\TenantContext::class)->setTenant(SaasTenant::findOrFail($tenant));
  DB::table('saas_tenant_feature_overrides')->updateOrInsert(['tenant_id'=>$tenant,'feature_key'=>'PERSONAL_NUMBER_BRIDGE'],['enabled'=>1,'updated_at'=>now(),'created_at'=>now()]);app(\App\Services\FeatureGate::class)->invalidateTenantCache($tenant);
  DB::table('users')->insert(['id'=>10,'tenant_id'=>$tenant,'name'=>'Agent','email'=>'forward@example.test','password'=>bcrypt('test-password'),'personal_number'=>1,'mobile_number'=>'+971500111100','created_at'=>now(),'updated_at'=>now()]);
  $contact=DB::table('contacts')->insertGetId(['tenant_id'=>$tenant,'wa_id'=>'971500111111','phone_e164'=>'971500111111','name'=>'Test','created_at'=>now(),'updated_at'=>now()]);
  $id=DB::table('conversations')->insertGetId(['tenant_id'=>$tenant,'contact_id'=>$contact,'assigned_to'=>10,'status'=>'open','created_at'=>now(),'updated_at'=>now()]);
  $wa=\Mockery::mock(\App\Services\WhatsAppService::class);$wa->shouldReceive('sendText')->once()->withArgs(fn($phone,$text)=>$phone==='+971500111100' && str_contains($text,"#C-$id") && str_contains($text,'I need help'));$this->app->instance(\App\Services\WhatsAppService::class,$wa);
  $method=new \ReflectionMethod(WaWebhookController::class,'forwardInboundToAssignedPersonalAgent');$method->invoke(app(WaWebhookController::class),\App\Models\Conversation::findOrFail($id),\App\Models\Contact::findOrFail($contact),'text',[],'I need help');
 }
 public function test_personal_agent_reply_is_logged_to_the_correct_customer_conversation():void {
  $tenant=SaasTenant::where('is_default',true)->firstOrFail()->id;
  app(\App\Services\Tenancy\TenantContext::class)->setTenant(SaasTenant::findOrFail($tenant));
  DB::table('saas_tenant_feature_overrides')->updateOrInsert(['tenant_id'=>$tenant,'feature_key'=>'PERSONAL_NUMBER_BRIDGE'],['enabled'=>1,'updated_at'=>now(),'created_at'=>now()]);app(\App\Services\FeatureGate::class)->invalidateTenantCache($tenant);
  DB::table('users')->insert(['id'=>10,'tenant_id'=>$tenant,'name'=>'Agent','email'=>'bridge@example.test','password'=>bcrypt('test-password'),'personal_number'=>1,'mobile_number'=>'+971500111100','created_at'=>now(),'updated_at'=>now()]);
  $contact=DB::table('contacts')->insertGetId(['tenant_id'=>$tenant,'wa_id'=>'971500111111','phone_e164'=>'971500111111','name'=>'Test','created_at'=>now(),'updated_at'=>now()]);
  $conversation=DB::table('conversations')->insertGetId(['tenant_id'=>$tenant,'contact_id'=>$contact,'assigned_to'=>10,'status'=>'open','created_at'=>now(),'updated_at'=>now()]);
  \Illuminate\Support\Facades\Queue::fake();
  $method=new \ReflectionMethod(WaWebhookController::class,'handleInboundPersonalAgentMessage');
  $result=$method->invoke(app(WaWebhookController::class),'971500111100',$tenant,'text',['text'=>['body'=>"#C-$conversation Your car is ready"]]);
  $this->assertTrue($result);$this->assertDatabaseHas('messages',['tenant_id'=>$tenant,'conversation_id'=>$conversation,'body'=>'Your car is ready','direction'=>'out']);
  \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\SendWaTextJob::class);
 }
 public function test_reply_requires_an_open_conversation_reference_assigned_to_the_agent():void {
  $tenant=SaasTenant::where('is_default',true)->firstOrFail()->id;
  $contact=DB::table('contacts')->insertGetId(['tenant_id'=>$tenant,'wa_id'=>'971500111111','phone_e164'=>'971500111111','name'=>'Test','created_at'=>now(),'updated_at'=>now()]);
  foreach ([10,11] as $id) DB::table('users')->insert(['id'=>$id,'tenant_id'=>$tenant,'name'=>'Agent','email'=>'agent'.$id.'@example.test','password'=>bcrypt('test-password'),'created_at'=>now(),'updated_at'=>now()]);
  $one=DB::table('conversations')->insertGetId(['tenant_id'=>$tenant,'contact_id'=>$contact,'assigned_to'=>10,'status'=>'open','created_at'=>now(),'updated_at'=>now()]);
  $two=DB::table('conversations')->insertGetId(['tenant_id'=>$tenant,'contact_id'=>$contact,'assigned_to'=>11,'status'=>'open','created_at'=>now(),'updated_at'=>now()]);
  $closed=DB::table('conversations')->insertGetId(['tenant_id'=>$tenant,'contact_id'=>$contact,'assigned_to'=>10,'status'=>'resolve','created_at'=>now(),'updated_at'=>now()]);
  $method=new \ReflectionMethod(WaWebhookController::class,'resolveBridgeTargetConversation');$controller=app(WaWebhookController::class);
  $this->assertNull($method->invoke($controller,[10],$tenant,'Hello'));
  $this->assertNull($method->invoke($controller,[10],$tenant,"#C-$two Hello"));
  $this->assertNull($method->invoke($controller,[10],$tenant,"#C-$closed Hello"));
  $this->assertSame($one,$method->invoke($controller,[10],$tenant,"#C-$one Hello")->id);
 }
}
