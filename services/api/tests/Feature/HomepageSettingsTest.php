<?php
namespace Tests\Feature;
use App\Models\{Organization,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class HomepageSettingsTest extends TestCase {
 use RefreshDatabase;
 public function test_visibility_is_publicly_readable_and_only_authorised_admin_can_update(): void {
  $defaults=$this->getJson('/api/v1/public/homepage-sections')->assertOk()->json('data');
  $this->assertTrue($defaults['fleet']);
  $this->putJson('/api/v1/admin/homepage-sections',['sections'=>$defaults])->assertUnauthorized();
  $user=User::factory()->create();$org=Organization::create(['name'=>'Maestro','type'=>'platform','status'=>'active']);$org->memberships()->create(['user_id'=>$user->id,'role_key'=>'platform_admin','status'=>'active']);$headers=['Authorization'=>'Bearer '.$user->createToken('test')->plainTextToken,'X-Organization-ID'=>$org->public_id];
  $settings=[...$defaults,'brands'=>false];$this->putJson('/api/v1/admin/homepage-sections',['sections'=>$settings],$headers)->assertOk()->assertJsonPath('data.brands',false);
  $this->getJson('/api/v1/public/homepage-sections')->assertOk()->assertJsonPath('data.brands',false)->assertJsonPath('data.fleet',true);
 }
 public function test_social_profiles_are_protected_and_validate_the_real_network_host(): void {
  $this->putJson('/api/v1/admin/social-profiles',['profiles'=>['instagram'=>'https://instagram.com/example']])->assertUnauthorized();
  $user=User::factory()->create();$org=Organization::create(['name'=>'Maestro','type'=>'platform','status'=>'active']);$org->memberships()->create(['user_id'=>$user->id,'role_key'=>'platform_admin','status'=>'active']);$headers=['Authorization'=>'Bearer '.$user->createToken('test')->plainTextToken,'X-Organization-ID'=>$org->public_id];
  $this->putJson('/api/v1/admin/social-profiles',['profiles'=>['instagram'=>'https://instagram.com.evil.example/profile']],$headers)->assertUnprocessable();
  $this->putJson('/api/v1/admin/social-profiles',['profiles'=>['instagram'=>'https://www.instagram.com/example']],$headers)->assertOk()->assertJsonPath('data.instagram','https://www.instagram.com/example');
  $this->getJson('/api/v1/public/social-profiles')->assertOk()->assertJsonPath('data.instagram','https://www.instagram.com/example')->assertJsonPath('data.facebook',null);
 }
}
