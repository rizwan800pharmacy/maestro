<?php
namespace Tests\Feature;
use App\Models\{MaestroCustomerAccount,Organization,PlatformSetting,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class MaestroCustomerAuthTest extends TestCase {
 use RefreshDatabase;
 private function payload():array{return ['channel'=>'email','identifier'=>'guest@example.test'];}
 public function test_real_email_otp_uses_configured_mailer_without_exposing_code():void {
  \App\Models\MaestroNotificationProvider::create(['channel'=>'email','driver'=>'smtp','settings'=>['host'=>'smtp.example.test','port'=>587,'encryption'=>'tls','username'=>'mailer','from_address'=>'info@example.test','from_name'=>'Maestro'],'secret'=>'test-password']);
  PlatformSetting::updateOrCreate(['group'=>'maestro_notifications','key'=>'configuration'],['value'=>['channels'=>['email'=>true],'types'=>['verification_code'=>true],'templates'=>[['type'=>'verification_code','channel'=>'email','locale'=>'en','subject'=>'Verification','body'=>'Your code is {{code}}']]]]);
  $body=null;$mailer=\Mockery::mock(\Illuminate\Mail\Mailer::class);$mailer->shouldReceive('send')->once()->andReturnUsing(function($views,$data,$callback)use(&$body){$body=$data['body'];});\Illuminate\Support\Facades\Mail::shouldReceive('build')->once()->andReturn($mailer);
  $r=$this->postJson('/api/v1/maestro-customer-auth/request',$this->payload())->assertCreated()->assertJsonMissingPath('data.testing_code')->assertJsonPath('data.testing_mode',false);
  preg_match('/[0-9]{6}/',$body,$match);$this->assertNotEmpty($match[0]??null);$this->postJson('/api/v1/maestro-customer-auth/verify',['challenge_id'=>$r->json('data.challenge_id'),'code'=>$match[0]])->assertOk()->assertJsonPath('data.testing_mode',false);$this->assertDatabaseHas('maestro_customer_accounts',['identifier'=>'guest@example.test','testing'=>false]);
 }
 public function test_unavailable_verification_delivery_removes_challenge():void {$this->postJson('/api/v1/maestro-customer-auth/request',$this->payload())->assertStatus(503)->assertJsonMissingPath('data.testing_code');$this->assertDatabaseCount('otp_challenges',0);}
 public function test_smtp_failure_does_not_leak_error_or_leave_challenge():void {
  \App\Models\MaestroNotificationProvider::create(['channel'=>'email','driver'=>'smtp','settings'=>['host'=>'smtp.example.test','port'=>587,'encryption'=>'tls','from_address'=>'info@example.test','from_name'=>'Maestro'],'secret'=>'test-password']);
  PlatformSetting::updateOrCreate(['group'=>'maestro_notifications','key'=>'configuration'],['value'=>['channels'=>['email'=>true],'types'=>['verification_code'=>true],'templates'=>[['type'=>'verification_code','channel'=>'email','locale'=>'en','subject'=>'Verification','body'=>'Your code is {{code}}']]]]);
  \Illuminate\Support\Facades\Mail::shouldReceive('build')->once()->andThrow(new \RuntimeException('sensitive-smtp-error'));
  $r=$this->postJson('/api/v1/maestro-customer-auth/request',$this->payload())->assertStatus(503);$this->assertStringNotContainsString('sensitive-smtp-error',$r->getContent());$this->assertDatabaseCount('otp_challenges',0);
 }
 public function test_notification_preferences_are_private_and_opt_in():void {
  PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>true]]);$a=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'a@example.test','name'=>'A','testing'=>true]);$b=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'b@example.test','name'=>'B','testing'=>true]);$ha=['Authorization'=>'Bearer '.$a->createToken('test',['maestro:customer'])->plainTextToken];$hb=['Authorization'=>'Bearer '.$b->createToken('test',['maestro:customer'])->plainTextToken];$path='/api/v1/maestro-customer-auth/notification-preferences';
  $this->getJson($path)->assertUnauthorized();$this->getJson($path,$ha)->assertOk()->assertJsonPath('data.email',false)->assertJsonPath('meta.delivery_enabled',false);
  $this->putJson($path,['email'=>true,'sms'=>false,'whatsapp'=>true],$ha)->assertOk()->assertJsonPath('data.whatsapp',true);$this->assertNull($b->fresh()->notification_preferences);
  $this->app['auth']->forgetGuards();$this->getJson($path,$hb)->assertOk()->assertJsonPath('data.whatsapp',false);$this->putJson($path,['email'=>'invalid','sms'=>false,'whatsapp'=>false],$hb)->assertUnprocessable();
 }
 public function test_customer_can_update_only_their_name():void {
  PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>true]]);$a=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'a@example.test','name'=>'A','testing'=>true]);$b=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'b@example.test','name'=>'B','testing'=>true]);$path='/api/v1/maestro-customer-auth/me';$h=['Authorization'=>'Bearer '.$a->createToken('test',['maestro:customer'])->plainTextToken];
  $this->patchJson($path,['name'=>'Changed'])->assertUnauthorized();$this->patchJson($path,['name'=>'Changed','identifier'=>'b@example.test'],$h)->assertOk()->assertJsonPath('data.name','Changed')->assertJsonPath('data.identifier','a@example.test');$this->assertSame('B',$b->fresh()->name);$this->patchJson($path,['name'=>' '],$h)->assertUnprocessable();
 }
 public function test_customer_profile_email_and_date_of_birth_are_private_and_validated():void {
  PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>true]]);
  $a=MaestroCustomerAccount::create(['channel'=>'phone','identifier'=>'971500000111','name'=>'A','testing'=>true]);$b=MaestroCustomerAccount::create(['channel'=>'phone','identifier'=>'971500000222','name'=>'B','testing'=>true]);$h=['Authorization'=>'Bearer '.$a->createToken('test',['maestro:customer'])->plainTextToken];
  $this->patchJson('/api/v1/maestro-customer-auth/me',['name'=>'A','profile_email'=>'a@example.test','date_of_birth'=>'1990-06-15'],$h)->assertOk()->assertJsonPath('data.profile_email','a@example.test')->assertJsonPath('data.date_of_birth','1990-06-15')->assertJsonPath('data.identifier','971500000111');
  $this->assertNull($b->fresh()->profile_email);$this->assertNull($b->fresh()->date_of_birth);
  $this->patchJson('/api/v1/maestro-customer-auth/me',['name'=>'A','profile_email'=>'invalid','date_of_birth'=>now()->addDay()->toDateString()],$h)->assertUnprocessable()->assertJsonValidationErrors(['profile_email','date_of_birth']);
  $this->patchJson('/api/v1/maestro-customer-auth/me',['name'=>'A','profile_email'=>null,'date_of_birth'=>null],$h)->assertOk()->assertJsonPath('data.profile_email',null)->assertJsonPath('data.date_of_birth',null);
 }
 public function test_saved_vehicles_are_scoped_to_each_account():void {
  PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>true]]);
  $a=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'a@example.test','name'=>'A','testing'=>true]);$b=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'b@example.test','name'=>'B','testing'=>true]);
  $ha=['Authorization'=>'Bearer '.$a->createToken('test',['maestro:customer'])->plainTextToken];$hb=['Authorization'=>'Bearer '.$b->createToken('test',['maestro:customer'])->plainTextToken];
  $v=\App\Models\RentalVehicle::create(['reference'=>'CAR-TEST','name'=>'Test car','brand'=>'Nissan','year'=>2025,'category'=>'SUV','branch'=>'Dubai','plate'=>'T-123','color'=>'White','seats'=>5,'daily_rate'=>100,'weekly_rate'=>600,'monthly_rate'=>2000,'deposit'=>1000,'image_url'=>'/assets/maestro/car.jpg','status'=>'available']);$path='/api/v1/maestro-customer-auth/saved-vehicles';
  $this->getJson($path)->assertUnauthorized();$this->putJson($path.'/'.$v->public_id,[],$ha)->assertNoContent();$this->putJson($path.'/'.$v->public_id,[],$ha)->assertNoContent();$this->assertDatabaseCount('maestro_customer_saved_vehicles',1);
  $this->getJson($path,$ha)->assertOk()->assertJsonCount(1,'data')->assertJsonMissingPath('data.0.plate');$this->app['auth']->forgetGuards();$this->getJson($path,$hb)->assertOk()->assertJsonCount(0,'data');
  $this->deleteJson($path.'/'.$v->public_id,[],$hb)->assertNoContent();$this->assertDatabaseCount('maestro_customer_saved_vehicles',1);$this->app['auth']->forgetGuards();$this->deleteJson($path.'/'.$v->public_id,[],$ha)->assertNoContent();$this->assertDatabaseCount('maestro_customer_saved_vehicles',0);
 }
 public function test_testing_mode_creates_real_separate_account_and_restricts_token():void {
  $this->postJson('/api/v1/maestro-customer-auth/request',$this->payload())->assertStatus(503);
  PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>true]]);
  $r=$this->postJson('/api/v1/maestro-customer-auth/request',$this->payload())->assertCreated()->assertJsonPath('data.testing_mode',true);$code=$r->json('data.testing_code');
  $v=$this->postJson('/api/v1/maestro-customer-auth/verify',['challenge_id'=>$r->json('data.challenge_id'),'code'=>$code])->assertOk();$token=$v->json('data.token');
  $this->assertDatabaseHas('maestro_customer_accounts',['identifier'=>'guest@example.test','testing'=>true]);$this->assertDatabaseMissing('users',['email'=>'guest@example.test']);
  $h=['Authorization'=>'Bearer '.$token];$this->getJson('/api/v1/maestro-customer-auth/me',$h)->assertOk()->assertJsonPath('data.identifier','guest@example.test');
  $this->getJson('/api/v1/rental/admin/dashboard',$h)->assertForbidden();$this->getJson('/api/v1/account/dashboard',$h)->assertForbidden();
  $this->postJson('/api/v1/maestro-customer-auth/verify',['challenge_id'=>$r->json('data.challenge_id'),'code'=>$code])->assertUnprocessable();
  $this->postJson('/api/v1/maestro-customer-auth/logout',[],$h)->assertNoContent();$this->app['auth']->forgetGuards();$this->getJson('/api/v1/maestro-customer-auth/me',$h)->assertUnauthorized();
 }
 public function test_signup_requests_only_contact_then_collects_name():void {
  PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>true]]);
  $challenge=$this->postJson('/api/v1/maestro-customer-auth/request',$this->payload())->assertCreated();
  $result=$this->postJson('/api/v1/maestro-customer-auth/verify',['challenge_id'=>$challenge->json('data.challenge_id'),'code'=>$challenge->json('data.testing_code')])->assertOk()->assertJsonPath('data.name','');
  $h=['Authorization'=>'Bearer '.$result->json('data.token')];$this->patchJson('/api/v1/maestro-customer-auth/me',['name'=>'New Customer'],$h)->assertOk()->assertJsonPath('data.name','New Customer');
 }
 public function test_customer_documents_are_private_and_account_scoped():void {
  \Illuminate\Support\Facades\Storage::fake('rental_inspections');PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>true]]);
  $a=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'docs-a@example.test','name'=>'A','testing'=>true]);$b=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'docs-b@example.test','name'=>'B','testing'=>true]);
  $ha=['Authorization'=>'Bearer '.$a->createToken('test',['maestro:customer'])->plainTextToken];$hb=['Authorization'=>'Bearer '.$b->createToken('test',['maestro:customer'])->plainTextToken];$path='/api/v1/maestro-customer-auth/documents';
  $this->getJson($path)->assertUnauthorized();$response=$this->post($path,['type'=>'driving_licence','document'=>\Illuminate\Http\UploadedFile::fake()->create('licence.pdf',10,'application/pdf')],$ha+['Accept'=>'application/json'])->assertOk()->assertJsonPath('meta.verification_status','pending');$id=$response->json('data.0.public_id');$this->get($path.'/'.$id,$ha)->assertOk();
  $this->app['auth']->forgetGuards();$this->getJson($path,$hb)->assertOk()->assertJsonCount(0,'data');$this->get($path.'/'.$id,$hb)->assertNotFound();
  $this->app['auth']->forgetGuards();$this->post($path,['type'=>'invalid','document'=>\Illuminate\Http\UploadedFile::fake()->create('licence.pdf',10,'application/pdf')],$ha+['Accept'=>'application/json'])->assertUnprocessable();
 }
 public function test_account_language_is_saved_and_isolated():void {
  PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>true]]);$challenge=$this->postJson('/api/v1/maestro-customer-auth/request',[...$this->payload(),'locale'=>'ar'])->assertCreated();$result=$this->postJson('/api/v1/maestro-customer-auth/verify',['challenge_id'=>$challenge->json('data.challenge_id'),'code'=>$challenge->json('data.testing_code')])->assertOk()->assertJsonPath('data.preferred_locale','ar');$h=['Authorization'=>'Bearer '.$result->json('data.token')];
  $this->getJson('/api/v1/maestro-customer-auth/me',$h)->assertOk()->assertJsonPath('data.preferred_locale','ar');$this->putJson('/api/v1/maestro-customer-auth/language',['locale'=>'en'],$h)->assertOk()->assertJsonPath('data.preferred_locale','en');$this->putJson('/api/v1/maestro-customer-auth/language',['locale'=>'fr'],$h)->assertUnprocessable();$this->assertDatabaseHas('maestro_customer_accounts',['identifier'=>'guest@example.test','preferred_locale'=>'en']);
 }
 public function test_registered_accounts_are_visible_only_to_authorized_rental_staff():void {
  $account=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'person@example.test','name'=>'Registered Customer','testing'=>true]);
  $path='/api/v1/rental/admin/customer-accounts';$this->getJson($path)->assertUnauthorized();
  $user=User::factory()->create();$org=Organization::create(['name'=>'Maestro','type'=>'platform','status'=>'active']);$org->memberships()->create(['user_id'=>$user->id,'role_key'=>'platform_admin','status'=>'active']);$h=['Authorization'=>'Bearer '.$user->createToken('test')->plainTextToken,'X-Organization-ID'=>$org->public_id];
  $this->getJson($path,$h)->assertOk()->assertJsonFragment(['name'=>'Registered Customer','identifier'=>'person@example.test','testing'=>true])->assertJsonMissingPath('data.0.date_of_birth');
  $this->app['auth']->forgetGuards();$h['Authorization']='Bearer '.$account->createToken('customer',['maestro:customer'])->plainTextToken;$this->getJson($path,$h)->assertForbidden();
 }
 public function test_staff_can_review_account_documents_and_replacement_resets_approval():void {
  \Illuminate\Support\Facades\Storage::fake('rental_inspections');PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>true]]);
  $a=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'review@example.test','name'=>'Review','testing'=>true]);$b=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'other@example.test','name'=>'Other','testing'=>true]);$customer=['Authorization'=>'Bearer '.$a->createToken('customer',['maestro:customer'])->plainTextToken,'Accept'=>'application/json'];$path='/api/v1/maestro-customer-auth/documents';
  $uploaded=$this->post($path,['type'=>'identity','document'=>\Illuminate\Http\UploadedFile::fake()->create('identity.pdf',10,'application/pdf')],$customer)->assertOk()->json('data.0.public_id');$staffPath='/api/v1/rental/admin/customer-accounts/'.$a->public_id.'/documents';$this->app['auth']->forgetGuards();$this->getJson($staffPath)->assertUnauthorized();$this->getJson($staffPath,$customer)->assertForbidden();
  $u=User::factory()->create();$o=Organization::create(['name'=>'Maestro','type'=>'platform','status'=>'active']);$o->memberships()->create(['user_id'=>$u->id,'role_key'=>'platform_admin','status'=>'active']);$h=['Authorization'=>'Bearer '.$u->createToken('staff')->plainTextToken,'X-Organization-ID'=>$o->public_id];$this->app['auth']->forgetGuards();$this->getJson($staffPath,$h)->assertOk()->assertJsonPath('data.0.review_status','pending');$this->get($staffPath.'/'.$uploaded,$h)->assertOk();$this->assertDatabaseHas('audit_logs',['action'=>'maestro.account_document.downloaded','resource_id'=>$uploaded]);$this->get('/api/v1/rental/admin/customer-accounts/'.$b->public_id.'/documents/'.$uploaded,$h)->assertNotFound();
  $this->patchJson($staffPath.'/'.$uploaded,['status'=>'rejected'],$h)->assertUnprocessable();$this->patchJson($staffPath.'/'.$uploaded,['status'=>'approved'],$h)->assertOk()->assertJsonPath('data.review_status','approved');$this->assertDatabaseHas('audit_logs',['action'=>'maestro.account_document.reviewed','resource_id'=>$uploaded]);
  $this->app['auth']->forgetGuards();$this->getJson($path,$customer)->assertOk()->assertJsonPath('data.0.review_status','approved');$new=$this->post($path,['type'=>'identity','document'=>\Illuminate\Http\UploadedFile::fake()->create('new.pdf',10,'application/pdf')],$customer)->assertOk()->assertJsonPath('data.0.review_status','pending')->json('data.0.public_id');$this->assertNotSame($uploaded,$new);
  $this->app['auth']->forgetGuards();$this->patchJson($staffPath.'/'.$uploaded,['status'=>'approved'],$h)->assertNotFound();$this->getJson($staffPath,$h)->assertOk()->assertJsonPath('data.0.review_status','pending');
 }
 public function test_arabic_verification_uses_arabic_template():void {
  \App\Models\MaestroNotificationProvider::create(['channel'=>'email','driver'=>'smtp','settings'=>['host'=>'smtp.example.test','port'=>587,'encryption'=>'tls','from_address'=>'info@example.test','from_name'=>'Maestro'],'secret'=>'test-password']);
  PlatformSetting::updateOrCreate(['group'=>'maestro_notifications','key'=>'configuration'],['value'=>['channels'=>['email'=>true],'types'=>['verification_code'=>true],'templates'=>[['type'=>'verification_code','channel'=>'email','locale'=>'en','body'=>'English {{code}}'],['type'=>'verification_code','channel'=>'email','locale'=>'ar','body'=>'Arabic {{code}}']]]]);
  $body=null;$mailer=\Mockery::mock(\Illuminate\Mail\Mailer::class);$mailer->shouldReceive('send')->once()->andReturnUsing(function($views,$data,$callback)use(&$body){$body=$data['body'];});\Illuminate\Support\Facades\Mail::shouldReceive('build')->once()->andReturn($mailer);
  $this->postJson('/api/v1/maestro-customer-auth/request',[...$this->payload(),'locale'=>'ar'])->assertCreated();$this->assertStringStartsWith('Arabic ',$body);
 }
 public function test_testing_mode_flag_requires_permission():void {
  $path='/api/v1/rental/admin/notifications/auth-settings';$this->putJson($path,['testing_mode'=>true])->assertUnauthorized();$u=User::factory()->create();$o=Organization::create(['name'=>'Maestro','type'=>'platform','status'=>'active']);$o->memberships()->create(['user_id'=>$u->id,'role_key'=>'platform_admin','status'=>'active']);$h=['Authorization'=>'Bearer '.$u->createToken('test')->plainTextToken,'X-Organization-ID'=>$o->public_id];$this->putJson($path,['testing_mode'=>true],$h)->assertOk()->assertJsonPath('data.testing_mode',true);$this->assertDatabaseHas('audit_logs',['action'=>'maestro.auth.testing_mode.updated']);
 }
 public function test_public_demo_otp_is_restricted_to_one_phone_and_isolated():void {
  $this->app['env']='production';config(['rental.public_demo_otp_phone'=>'971552570361']);
  $path='/api/v1/maestro-customer-auth/';$payload=['channel'=>'phone','identifier'=>'+971 55 257 0361'];
  $real=MaestroCustomerAccount::create(['channel'=>'phone','identifier'=>'971552570361','name'=>'Real account','testing'=>false]);
  $challenge=$this->postJson($path.'request',$payload)->assertCreated()->assertJsonPath('data.testing_mode',true)->assertHeader('Cache-Control','no-store, private');
  $this->postJson($path.'request',['channel'=>'phone','identifier'=>'971552570363'])->assertStatus(503);
  $result=$this->postJson($path.'verify',['challenge_id'=>$challenge->json('data.challenge_id'),'code'=>$challenge->json('data.testing_code')])->assertOk()->assertJsonPath('data.testing_mode',true);
  $this->assertDatabaseHas('maestro_customer_accounts',['identifier'=>'971552570361','testing'=>true]);$this->assertSame('Real account',$real->fresh()->name);
  $h=['Authorization'=>'Bearer '.$result->json('data.token')];$this->getJson($path.'me',$h)->assertOk()->assertJsonPath('data.testing_mode',true);$this->getJson('/api/v1/rental/admin/dashboard',$h)->assertForbidden();
  config(['rental.public_demo_otp_phone'=>'']);$this->getJson($path.'me',$h)->assertForbidden();
 }
 public function test_verified_signup_and_login_record_declared_channel_and_verification_method():void {
  PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>true]]);
  $first=$this->postJson('/api/v1/maestro-customer-auth/request',[...$this->payload(),'sales_channel'=>'mobile_app'])->assertCreated();
  $this->postJson('/api/v1/maestro-customer-auth/verify',['challenge_id'=>$first->json('data.challenge_id'),'code'=>$first->json('data.testing_code')==='000000'?'000001':'000000'])->assertUnprocessable();$this->assertDatabaseCount('maestro_customer_auth_events',0);
  $this->postJson('/api/v1/maestro-customer-auth/verify',['challenge_id'=>$first->json('data.challenge_id'),'code'=>$first->json('data.testing_code')])->assertOk();
  $this->assertDatabaseHas('maestro_customer_auth_events',['event'=>'signup','sales_channel'=>'mobile_app','verification_method'=>'email']);
  $second=$this->postJson('/api/v1/maestro-customer-auth/request',[...$this->payload(),'sales_channel'=>'website'])->assertCreated();
  $this->postJson('/api/v1/maestro-customer-auth/verify',['challenge_id'=>$second->json('data.challenge_id'),'code'=>$second->json('data.testing_code')])->assertOk();
  $this->assertDatabaseHas('maestro_customer_auth_events',['event'=>'login','sales_channel'=>'website','verification_method'=>'email']);$this->assertDatabaseCount('maestro_customer_auth_events',2);
  $this->travel(2)->minutes();$this->postJson('/api/v1/maestro-customer-auth/request',[...$this->payload(),'sales_channel'=>'phone'])->assertUnprocessable()->assertJsonValidationErrors('sales_channel');
 }

 public function test_signin_headers_capture_platform_after_verified_otp():void {
  PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>true]]);$h=['X-Maestro-Channel'=>'mobile_app','X-Maestro-Platform'=>'android'];$challenge=$this->postJson('/api/v1/maestro-customer-auth/request',$this->payload(),$h)->assertCreated();$this->postJson('/api/v1/maestro-customer-auth/verify',['challenge_id'=>$challenge->json('data.challenge_id'),'code'=>$challenge->json('data.testing_code')])->assertOk();$this->assertDatabaseHas('maestro_customer_auth_events',['event'=>'signup','sales_channel'=>'mobile_app','app_platform'=>'android']);
 }

 public function test_customer_push_devices_are_scoped_to_verified_account():void {
  $a=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'push-a@example.test','name'=>'A','testing'=>false]);$b=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'push-b@example.test','name'=>'B','testing'=>false]);$ha=['Authorization'=>'Bearer '.$a->createToken('customer',['maestro:customer'])->plainTextToken];$hb=['Authorization'=>'Bearer '.$b->createToken('customer',['maestro:customer'])->plainTextToken];$path='/api/v1/maestro-customer-auth/push-devices';$d=['installation_id'=>'device_123','platform'=>'android','push_token'=>'fcm_device_token_example_1234567890','locale'=>'ar'];$this->postJson($path,$d)->assertUnauthorized();$this->postJson($path,$d,$ha)->assertOk()->assertJsonPath('data.registered',true);$this->app['auth']->forgetGuards();$this->deleteJson($path.'/device_123',[],$hb)->assertNoContent();$this->assertDatabaseHas('maestro_customer_push_devices',['maestro_customer_account_id'=>$a->id,'installation_id'=>'device_123','locale'=>'ar']);$this->app['auth']->forgetGuards();$this->deleteJson($path.'/device_123',[],$ha)->assertNoContent();$this->assertDatabaseCount('maestro_customer_push_devices',0);
 }

 public function test_store_review_otp_is_restricted_to_the_configured_mobile_account():void {
  $this->app['env']='production'; config(['rental.store_review_phone'=>'971552570361','rental.store_review_otp'=>'112233']);
  $url='/api/v1/maestro-customer-auth/';$payload=['channel'=>'phone','identifier'=>'971552570361','sales_channel'=>'mobile_app','app_platform'=>'ios'];
  $real=MaestroCustomerAccount::create(['channel'=>'phone','identifier'=>'971552570361','name'=>'Real','testing'=>false]);
  $this->postJson($url.'request',['channel'=>'phone','identifier'=>'971552570361'])->assertForbidden();
  $challenge=$this->postJson($url.'request',$payload)->assertCreated()->assertJsonMissingPath('data.testing_code')->json('data.challenge_id');
  $this->postJson($url.'verify',['challenge_id'=>$challenge,'code'=>'112233'])->assertOk()->assertJsonPath('data.testing_mode',true);
  $this->assertDatabaseHas('maestro_customer_accounts',['identifier'=>'971552570361','testing'=>true]);$this->assertSame('Real',$real->fresh()->name);
  $this->postJson($url.'request',[...$payload,'identifier'=>'971552570362'])->assertStatus(503);
 }
 public function test_account_deletion_removes_documents_and_tokens_but_not_other_accounts():void {
  PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>true]]);\Illuminate\Support\Facades\Storage::fake('rental_inspections');
  $a=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'delete@example.test','name'=>'A','testing'=>true]);$b=MaestroCustomerAccount::create(['channel'=>'email','identifier'=>'keep@example.test','name'=>'B','testing'=>true]);$token=$a->createToken('test',['maestro:customer'])->plainTextToken;$h=['Authorization'=>'Bearer '.$token];
  $this->post('/api/v1/maestro-customer-auth/documents',['type'=>'identity','document'=>\Illuminate\Http\UploadedFile::fake()->create('identity.pdf',10,'application/pdf')],[...$h,'Accept'=>'application/json'])->assertOk();
  $path=\Illuminate\Support\Facades\DB::table('maestro_account_documents')->where('maestro_customer_account_id',$a->id)->value('path');\Illuminate\Support\Facades\Storage::disk('rental_inspections')->assertExists($path);
  $this->deleteJson('/api/v1/maestro-customer-auth/me',[],$h)->assertNoContent();$this->assertDatabaseMissing('maestro_customer_accounts',['id'=>$a->id]);$this->assertDatabaseHas('maestro_customer_accounts',['id'=>$b->id]);\Illuminate\Support\Facades\Storage::disk('rental_inspections')->assertMissing($path);
  $this->app['auth']->forgetGuards();$this->getJson('/api/v1/maestro-customer-auth/me',$h)->assertUnauthorized();
 }
}
