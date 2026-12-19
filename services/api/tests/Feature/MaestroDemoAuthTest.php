<?php
namespace Tests\Feature;
use App\Models\{OtpChallenge,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class MaestroDemoAuthTest extends TestCase {
 use RefreshDatabase;
 public function test_demo_session_is_restricted_and_can_be_revoked():void {
  config(['rental.secure_otp'=>false]);$r=$this->postJson('/api/v1/maestro-demo-auth/request',['channel'=>'email','identifier'=>'guest@example.test','name'=>'Demo Guest'])->assertCreated();
  $challenge=$r->json('data.challenge_id');$code=$r->json('data.development_code');$this->assertNotEmpty($code);
  $wrong=$code==='000000'?'111111':'000000';$this->postJson('/api/v1/maestro-demo-auth/verify',['challenge_id'=>$challenge,'code'=>$wrong])->assertUnprocessable();
  $result=$this->postJson('/api/v1/maestro-demo-auth/verify',['challenge_id'=>$challenge,'code'=>$code])->assertOk()->assertJsonPath('data.demo',true);$token=$result->json('data.token');
  $this->assertDatabaseMissing('users',['email'=>'guest@example.test']);$user=User::where('name','Demo Guest')->firstOrFail();$this->assertStringEndsWith('@maestro-demo.invalid',$user->email);$this->assertSame(0,$user->memberships()->count());
  $this->postJson('/api/v1/maestro-demo-auth/verify',['challenge_id'=>$challenge,'code'=>$code])->assertUnprocessable();
  $h=['Authorization'=>'Bearer '.$token];$this->getJson('/api/v1/maestro-demo-auth/me',$h)->assertOk()->assertJsonPath('data.name','Demo Guest');$this->getJson('/api/v1/rental/admin/dashboard',$h)->assertStatus(400);$this->postJson('/api/v1/maestro-demo-auth/logout',[],$h)->assertNoContent();$this->app['auth']->forgetGuards();$this->getJson('/api/v1/maestro-demo-auth/me',$h)->assertUnauthorized();
 }
 public function test_demo_endpoint_is_disabled_when_secure_otp_is_enabled():void {config(['rental.secure_otp'=>true]);$this->postJson('/api/v1/maestro-demo-auth/request',['channel'=>'email','identifier'=>'guest@example.test','name'=>'Guest'])->assertNotFound();$this->assertSame(0,OtpChallenge::count());}
 public function test_real_user_is_not_used_by_demo_login():void {
  config(['rental.secure_otp'=>false]);$real=User::factory()->create(['email'=>'guest@example.test']);
  $r=$this->postJson('/api/v1/maestro-demo-auth/request',['channel'=>'email','identifier'=>$real->email,'name'=>'Demo'])->assertCreated();
  $t=$this->postJson('/api/v1/maestro-demo-auth/verify',['challenge_id'=>$r->json('data.challenge_id'),'code'=>$r->json('data.development_code')])->assertOk()->json('data.token');
  $this->assertSame(0,$real->tokens()->count());$this->getJson('/api/v1/maestro-demo-auth/me',['Authorization'=>'Bearer '.$t])->assertOk()->assertJsonPath('data.name','Demo');
 }
}
