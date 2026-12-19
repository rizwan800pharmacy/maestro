<?php
namespace Tests\Feature;
use App\Http\Controllers\Api\RentalVehicleMessageController;
use App\Models\SaasTenant;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
class MaestroVehicleMessageTest extends TestCase {
 use RefreshDatabase;
 private function context():array {
  $tenant=SaasTenant::where('is_default',true)->firstOrFail();app(TenantContext::class)->setTenant($tenant);
  $id=DB::table('users')->insertGetId(['tenant_id'=>$tenant->id,'name'=>'Agent','email'=>'vehicle-test@example.test','password'=>bcrypt('test-password'),'created_at'=>now(),'updated_at'=>now()]);
  $contact=DB::table('contacts')->insertGetId(['tenant_id'=>$tenant->id,'wa_id'=>'971500111111','phone_e164'=>'971500111111','name'=>'Test','created_at'=>now(),'updated_at'=>now()]);
  $conv=DB::table('conversations')->insertGetId(['tenant_id'=>$tenant->id,'contact_id'=>$contact,'status'=>'open','session_expires_at'=>now()->addHour(),'created_at'=>now(),'updated_at'=>now()]);
  config(['services.rental_demo'=>true,'services.logisti.identity_url'=>'http://rental-api','services.logisti.integration_token'=>'test-token']);
  return [User::findOrFail($id),$conv,$tenant->id];
 }
 public function test_vehicle_image_and_caption_are_recorded_in_demo_without_contacting_whatsapp():void {
  [$user,$conv,$tenant]=$this->context();$id='01J00000000000000000000000';
  Http::fake(['http://rental-api/api/v1/rental/support/vehicles*'=>Http::response(['data'=>[['id'=>$id,'name'=>'Demo Car','branch'=>'Dubai','daily_rate'=>100,'weekly_rate'=>600,'monthly_rate'=>2000,'deposit'=>500,'image_url'=>'/assets/maestro/mg.jpg']],'meta'=>['public_url'=>'https://example.test']],200)]);
  $wa=\Mockery::mock(WhatsAppService::class);$wa->shouldNotReceive('sendMediaByUrl');$request=new Request(['conversation_id'=>$conv,'vehicle_ids'=>[$id]]);$request->setUserResolver(fn()=>$user);
  $result=app(RentalVehicleMessageController::class)->send($request,$wa);$this->assertSame(200,$result->status());$this->assertTrue($result->getData(true)['demo']);
  $m=DB::table('messages')->where('tenant_id',$tenant)->where('conversation_id',$conv)->first();$this->assertSame('image',$m->type);$this->assertStringContainsString('Demo Car',$m->body);$this->assertStringContainsString('100.00',$m->body);$this->assertStringContainsString('https://example.test/assets/maestro/mg.jpg',$m->metadata);
 }
 public function test_live_transport_sends_one_image_with_the_vehicle_details():void {
  [$user,$conv]=$this->context();config(['services.rental_demo'=>false]);$id='01J00000000000000000000000';
  Http::fake(['http://rental-api/api/v1/rental/support/vehicles*'=>Http::response(['data'=>[['id'=>$id,'name'=>'Demo Car','branch'=>'Dubai','daily_rate'=>100,'weekly_rate'=>600,'monthly_rate'=>2000,'deposit'=>500,'image_url'=>'/assets/maestro/mg.jpg']],'meta'=>['public_url'=>'https://example.test']],200)]);
  $wa=\Mockery::mock(WhatsAppService::class);$wa->shouldReceive('sendMediaByUrl')->once()->withArgs(fn($to,$type,$image,$caption)=>$to==='971500111111' && $type==='image' && $image==='https://example.test/assets/maestro/mg.jpg' && str_contains($caption,'Demo Car') && str_contains($caption,'100.00'))->andReturn(['messages'=>[['id'=>'wamid-test']]]);
  $request=new Request(['conversation_id'=>$conv,'vehicle_ids'=>[$id]]);$request->setUserResolver(fn()=>$user);$result=app(RentalVehicleMessageController::class)->send($request,$wa);
  $this->assertSame(200,$result->status());$this->assertDatabaseHas('messages',['conversation_id'=>$conv,'wamid'=>'wamid-test','send_status'=>'sent']);
 }
 public function test_stale_vehicle_selection_is_not_sent():void {
  [$user,$conv]=$this->context();$id='01J00000000000000000000000';
  Http::fake(['http://rental-api/api/v1/rental/support/vehicles*'=>Http::response(['data'=>[],'meta'=>['public_url'=>'https://example.test']],200)]);
  $wa=\Mockery::mock(WhatsAppService::class);$wa->shouldNotReceive('sendMediaByUrl');$request=new Request(['conversation_id'=>$conv,'vehicle_ids'=>[$id]]);$request->setUserResolver(fn()=>$user);
  $result=app(RentalVehicleMessageController::class)->send($request,$wa);$this->assertSame(422,$result->status());$this->assertDatabaseMissing('messages',['conversation_id'=>$conv,'type'=>'image']);
 }
 public function test_expired_session_rejects_image_message():void {
  [$user,$conv]=$this->context();DB::table('conversations')->where('id',$conv)->update(['session_expires_at'=>now()->subMinute()]);
  $wa=\Mockery::mock(WhatsAppService::class);$wa->shouldNotReceive('sendMediaByUrl');$request=new Request(['conversation_id'=>$conv,'vehicle_ids'=>['01J00000000000000000000000']]);$request->setUserResolver(fn()=>$user);
  $this->expectException(HttpException::class);app(RentalVehicleMessageController::class)->send($request,$wa);
 }
}
