<?php
namespace Tests\Feature;
use App\Models\MaestroCustomerAccount;
use App\Services\MaestroFirebaseAuth;
use App\Services\MaestroPushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class MaestroPushSenderTest extends TestCase {
 use RefreshDatabase;
 public function test_targets_only_the_customer_and_removes_unregistered_tokens(): void {
  $a=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'a@example.test','name'=>'A','testing'=>false]);
  $b=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'b@example.test','name'=>'B','testing'=>false]);
  foreach ([[$a,'device_a','token_a'],[$a,'device_old','token_old'],[$b,'device_b','token_b']] as [$account,$id,$token]) DB::table('maestro_customer_push_devices')->insert(['maestro_customer_account_id'=>$account->id,'installation_id'=>$id,'platform'=>'android','push_token'=>$token,'locale'=>'en','last_seen_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
  $auth=\Mockery::mock(MaestroFirebaseAuth::class);$auth->shouldReceive('credentials')->once()->andReturn(['project_id'=>'maestro-test','access_token'=>'test-token']);
  Http::fake(fn ($request)=>$request['message']['token']==='token_old' ? Http::response(['error'=>['details'=>[['errorCode'=>'UNREGISTERED']]]],404) : Http::response(['name'=>'accepted'],200));
  $result=(new MaestroPushSender($auth))->send($a,'A title','A message',['type'=>'offer']);
  $this->assertSame(['accepted'=>1,'failed'=>1,'devices'=>2],$result);
  $this->assertDatabaseMissing('maestro_customer_push_devices',['installation_id'=>'device_old']);$this->assertDatabaseHas('maestro_customer_push_devices',['installation_id'=>'device_b']);Http::assertSentCount(2);
  Http::assertSent(fn ($request)=>$request['message']['token']==='token_a' && $request['message']['data']['type']==='offer');
 }
 public function test_all_audience_includes_guests_and_accounts_only_once(): void {
  $a=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'broadcast@example.test','name'=>'A','testing'=>false]);
  $customerToken='customer_token_123456789012345';$guestToken='guest_token_1234567890123456';
  DB::table('maestro_customer_push_devices')->insert(['maestro_customer_account_id'=>$a->id,'installation_id'=>'device_1','platform'=>'android','push_token'=>$customerToken,'locale'=>'en','last_seen_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
  foreach([$customerToken,$guestToken] as $token) DB::table('maestro_guest_push_devices')->insert(['token_hash'=>hash('sha256',$token),'platform'=>'android','push_token'=>$token,'locale'=>'en','last_seen_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
  $auth=\Mockery::mock(MaestroFirebaseAuth::class);$auth->shouldReceive('credentials')->twice()->andReturn(['project_id'=>'maestro-test','access_token'=>'test-token']);Http::fake(['*'=>Http::response(['name'=>'ok'],200)]);$sender=new MaestroPushSender($auth);
  $this->assertSame(['accepted'=>2,'failed'=>0,'devices'=>2],$sender->sendAudience('all',null,'Title','Body'));$this->assertSame(['accepted'=>1,'failed'=>0,'devices'=>1],$sender->sendAudience('guests',null,'Title','Body'));Http::assertSentCount(3);
 }
 public function test_device_is_reassigned_when_another_customer_signs_in(): void {
  $a=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'old@example.test','name'=>'A','testing'=>false]);$b=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'new@example.test','name'=>'B','testing'=>false]);
  $d=['installation_id'=>'device_123','platform'=>'android','push_token'=>'fcm_device_token_example_1234567890','locale'=>'en'];$url='/api/v1/maestro-customer-auth/push-devices';
  $this->postJson($url,$d,['Authorization'=>'Bearer '.$a->createToken('customer',['maestro:customer'])->plainTextToken])->assertOk();$this->app['auth']->forgetGuards();
  $this->postJson($url,$d,['Authorization'=>'Bearer '.$b->createToken('customer',['maestro:customer'])->plainTextToken])->assertOk();
  $this->assertDatabaseMissing('maestro_customer_push_devices',['maestro_customer_account_id'=>$a->id]);$this->assertDatabaseHas('maestro_customer_push_devices',['maestro_customer_account_id'=>$b->id]);
 }
 public function test_guest_registration_and_promotion_to_an_account(): void {
  $d=['platform'=>'android','push_token'=>'guest_test_token_123456789012345','locale'=>'en'];$this->postJson('/api/v1/rental/push-devices/guest',$d)->assertOk();$this->assertDatabaseCount('maestro_guest_push_devices',1);
  $account=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'member@example.test','name'=>'A','testing'=>false]);$this->app['auth']->forgetGuards();
  $this->postJson('/api/v1/maestro-customer-auth/push-devices',[...$d,'installation_id'=>'device_123'],['Authorization'=>'Bearer '.$account->createToken('customer',['maestro:customer'])->plainTextToken])->assertOk();
  $this->assertDatabaseCount('maestro_guest_push_devices',0);$this->assertDatabaseHas('maestro_customer_push_devices',['maestro_customer_account_id'=>$account->id]);
 }
 public function test_campaign_requires_staff_permission_and_blocks_broadcast_rental_details(): void {
  \Illuminate\Support\Facades\Bus::fake();$url='/api/v1/rental/admin/notifications/push';$payload=['audience'=>'all','title'=>'Hello','body'=>'Offer','type'=>'offer'];
  $this->postJson($url,$payload)->assertUnauthorized();$user=\App\Models\User::factory()->create();$org=\App\Models\Organization::create(['name'=>'Maestro','type'=>'platform','status'=>'active']);$org->memberships()->create(['user_id'=>$user->id,'role_key'=>'platform_admin','status'=>'active']);$headers=['Authorization'=>'Bearer '.$user->createToken('staff')->plainTextToken,'X-Organization-ID'=>$org->public_id];$this->app['auth']->forgetGuards();
  $this->postJson($url,[...$payload,'type'=>'rental','target_id'=>'RENTAL123'],$headers)->assertUnprocessable();$this->postJson($url,$payload,$headers)->assertStatus(202);$this->assertDatabaseHas('maestro_push_campaigns',['audience'=>'all','type'=>'offer','status'=>'queued']);
 }
 public function test_no_devices_does_not_request_credentials(): void {
  $account=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'none@example.test','name'=>'A','testing'=>false]);$auth=\Mockery::mock(MaestroFirebaseAuth::class);$auth->shouldNotReceive('credentials');
  $this->assertSame(['accepted'=>0,'failed'=>0,'devices'=>0],(new MaestroPushSender($auth))->send($account,'Title','Body'));
 }
}
