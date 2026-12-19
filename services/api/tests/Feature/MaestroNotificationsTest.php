<?php
namespace Tests\Feature;
use App\Models\{Organization,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class MaestroNotificationsTest extends TestCase {
 use RefreshDatabase;
 private function headers():array {$u=User::factory()->create();$o=Organization::create(['name'=>'Maestro','type'=>'platform','status'=>'active']);$o->memberships()->create(['user_id'=>$u->id,'role_key'=>'platform_admin','status'=>'active']);return ['Authorization'=>'Bearer '.$u->createToken('test')->plainTextToken,'X-Organization-ID'=>$o->public_id];}
 private function settings():array{return ['channels'=>['email'=>true,'sms'=>false,'whatsapp'=>false],'types'=>array_fill_keys(\App\Services\MaestroNotificationService::TYPES,false),'templates'=>[['type'=>'booking_requested','channel'=>'email','locale'=>'en','subject'=>'Booking {{reference}}','body'=>'Hello {{name}}, visit {{link}}']]];}
 public function test_settings_are_protected_audited_and_do_not_send():void {
  $path='/api/v1/rental/admin/notifications';$this->getJson($path)->assertUnauthorized();$h=$this->headers();$this->getJson($path,$h)->assertOk()->assertJsonPath('meta.delivery_enabled',false)->assertJsonPath('data.channels.email',false);
  $this->putJson($path,$this->settings(),$h)->assertOk()->assertJsonPath('data.channels.email',true)->assertJsonPath('meta.delivery_enabled',false);
  $this->assertDatabaseHas('audit_logs',['action'=>'maestro.notifications.updated']);$this->assertDatabaseCount('notification_deliveries',0);
  $this->postJson($path.'/preview',['body'=>'Hello {{name}} {{link}}','variables'=>['name'=>'Guest','link'=>'https://example.test']],$h)->assertOk()->assertJsonPath('data.body','Hello Guest https://example.test');
  $this->postJson($path.'/preview',['body'=>'{{password}}'],$h)->assertUnprocessable();
 }
 public function test_invalid_templates_and_duplicate_keys_are_rejected():void {
  $h=$this->headers();$data=$this->settings();$data['templates'][]=$data['templates'][0];$this->putJson('/api/v1/rental/admin/notifications',$data,$h)->assertUnprocessable();
  $data=$this->settings();$data['templates'][0]['body']='{{password}}';$this->putJson('/api/v1/rental/admin/notifications',$data,$h)->assertUnprocessable();
 }
 public function test_provider_secrets_are_encrypted_and_never_returned():void {
  $path='/api/v1/rental/admin/notifications/providers';$settings=['driver'=>'smtp','settings'=>['host'=>'smtp.example.test','port'=>587,'encryption'=>'tls','username'=>'mail-user','from_address'=>'info@example.test','from_name'=>'Maestro'],'secret'=>'private-test-password'];
  $this->putJson($path.'/email',$settings)->assertUnauthorized();$h=$this->headers();$response=$this->putJson($path.'/email',$settings,$h)->assertOk()->assertJsonPath('data.secret_configured',true)->assertJsonMissingPath('data.secret');
  $this->assertStringNotContainsString('private-test-password',$response->getContent());$stored=\Illuminate\Support\Facades\DB::table('maestro_notification_providers')->where('channel','email')->first();$this->assertStringNotContainsString('private-test-password',$stored->secret);
  $this->getJson($path,$h)->assertOk()->assertJsonMissingPath('data.0.secret');
  $this->putJson($path.'/email',[...$settings,'secret'=>null],$h)->assertOk()->assertJsonPath('data.secret_configured',true);
  $this->putJson($path.'/email',[...$settings,'secret'=>null,'clear_secret'=>true],$h)->assertOk()->assertJsonPath('data.secret_configured',false);
  $this->putJson($path.'/sms',['driver'=>'twilio','settings'=>['account_sid'=>'AC-test','from_number'=>'invalid']],$h)->assertUnprocessable();
 }
}
