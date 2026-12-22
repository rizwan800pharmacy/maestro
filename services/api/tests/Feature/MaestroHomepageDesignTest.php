<?php
namespace Tests\Feature;
use App\Models\{Organization,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class MaestroHomepageDesignTest extends TestCase {
 use RefreshDatabase;
 public function test_design_switch_requires_staff_permission_and_persists_only_valid_choices():void {
  $public='/api/v1/public/homepage-design';$admin='/api/v1/admin/homepage-design';
  $this->getJson($public)->assertOk()->assertJsonPath('data.design','cinematic');$this->putJson($admin,['design'=>'cinematic'])->assertUnauthorized();
  $u=User::factory()->create();$o=Organization::create(['name'=>'Maestro','type'=>'platform','status'=>'active']);$o->memberships()->create(['user_id'=>$u->id,'role_key'=>'platform_admin','status'=>'active']);$h=['Authorization'=>'Bearer '.$u->createToken('test')->plainTextToken,'X-Organization-ID'=>$o->public_id];
  $this->putJson($admin,['design'=>'unknown'],$h)->assertUnprocessable();$this->putJson($admin,['design'=>'cinematic'],$h)->assertOk()->assertJsonPath('data.design','cinematic');$this->getJson($public)->assertOk()->assertJsonPath('data.design','cinematic');$this->putJson($admin,['design'=>'classic'],$h)->assertOk()->assertJsonPath('data.design','classic');
 }
 public function test_vehicle_gallery_layout_is_public_and_requires_authorised_admin_to_change():void {
  $public='/api/v1/public/vehicle-gallery-layout';$admin='/api/v1/admin/vehicle-gallery-layout';
  $this->getJson($public)->assertOk()->assertJsonPath('data.layout','below');$this->putJson($admin,['layout'=>'side'])->assertUnauthorized();
  $u=User::factory()->create();$o=Organization::create(['name'=>'Maestro','type'=>'platform','status'=>'active']);$o->memberships()->create(['user_id'=>$u->id,'role_key'=>'platform_admin','status'=>'active']);$h=['Authorization'=>'Bearer '.$u->createToken('test')->plainTextToken,'X-Organization-ID'=>$o->public_id];
  $this->putJson($admin,['layout'=>'invalid'],$h)->assertUnprocessable();$this->putJson($admin,['layout'=>'side'],$h)->assertOk()->assertJsonPath('data.layout','side');$this->getJson($public)->assertOk()->assertJsonPath('data.layout','side');$this->putJson($admin,['layout'=>'below'],$h)->assertOk()->assertJsonPath('data.layout','below');
 }
 public function test_legal_pages_are_bilingual_public_and_only_admin_can_edit():void {
  $public='/api/v1/public/legal-pages';$admin='/api/v1/admin/legal-pages';$defaults=$this->getJson($public)->assertOk()->json('data');$this->assertNotEmpty($defaults['privacy']['en']);$this->assertNotEmpty($defaults['privacy']['ar']);$this->assertNotEmpty($defaults['terms']['en']);$this->assertNotEmpty($defaults['terms']['ar']);$this->putJson($admin,$defaults)->assertUnauthorized();
  $u=User::factory()->create();$o=Organization::create(['name'=>'Maestro','type'=>'platform','status'=>'active']);$o->memberships()->create(['user_id'=>$u->id,'role_key'=>'platform_admin','status'=>'active']);$h=['Authorization'=>'Bearer '.$u->createToken('test')->plainTextToken,'X-Organization-ID'=>$o->public_id];
  $this->putJson($admin,['privacy'=>['en'=>'only']],$h)->assertUnprocessable();$defaults['privacy']['ar']='سياسة الخصوصية';$defaults['terms']['en']='Updated terms';$this->putJson($admin,$defaults,$h)->assertOk();$this->getJson($public)->assertOk()->assertJsonPath('data.privacy.ar','سياسة الخصوصية')->assertJsonPath('data.terms.en','Updated terms');
 }
 public function test_website_whatsapp_number_is_admin_only_and_preserves_other_settings():void {
  $public='/api/v1/public/whatsapp';$admin='/api/v1/admin/whatsapp-number';$this->putJson($admin,['phone'=>'+971 50 123 4567'])->assertUnauthorized();
  $u=User::factory()->create();$o=Organization::create(['name'=>'Maestro','type'=>'platform','status'=>'active']);$o->memberships()->create(['user_id'=>$u->id,'role_key'=>'platform_admin','status'=>'active']);$h=['Authorization'=>'Bearer '.$u->createToken('test')->plainTextToken,'X-Organization-ID'=>$o->public_id];
  \App\Models\PlatformSetting::updateOrCreate(['group'=>'integrations','key'=>'channels'],['value'=>['public_app_url'=>'https://example.test']]);
  $this->putJson($admin,['phone'=>'invalid'],$h)->assertUnprocessable();$this->putJson($admin,['phone'=>'+971 50 123 4567'],$h)->assertOk()->assertJsonPath('data.phone','971501234567');$this->getJson($public)->assertOk()->assertJsonPath('data.phone','971501234567');$this->assertSame('https://example.test',\App\Models\PlatformSetting::where('group','integrations')->where('key','channels')->first()->value['public_app_url']);$this->putJson($admin,['phone'=>''],$h)->assertOk()->assertJsonPath('data.phone',null);
 }
 public function test_featured_vehicle_requires_permission_and_never_exposes_private_fields():void {
  $v=\App\Models\RentalVehicle::create(['reference'=>'SPOT','name'=>'Spotlight car','brand'=>'BMW','year'=>2025,'category'=>'Luxury','branch'=>'Dubai','plate'=>'PRIVATE-123','color'=>'White','seats'=>5,'daily_rate'=>200,'weekly_rate'=>1200,'monthly_rate'=>4000,'deposit'=>1000,'image_url'=>'/assets/maestro/bmw.jpg','status'=>'available']);
  $public='/api/v1/public/homepage-featured-vehicle';$admin='/api/v1/admin/homepage-featured-vehicle';$this->getJson($public)->assertOk()->assertJsonPath('data',null);$this->putJson($admin,['enabled'=>true,'vehicle_id'=>$v->public_id])->assertUnauthorized();
  $u=User::factory()->create();$o=Organization::create(['name'=>'Maestro','type'=>'platform','status'=>'active']);$o->memberships()->create(['user_id'=>$u->id,'role_key'=>'platform_admin','status'=>'active']);$h=['Authorization'=>'Bearer '.$u->createToken('test')->plainTextToken,'X-Organization-ID'=>$o->public_id];
  $this->putJson($admin,['enabled'=>true,'vehicle_id'=>'invalid'],$h)->assertUnprocessable();$this->putJson($admin,['enabled'=>true,'vehicle_id'=>$v->public_id],$h)->assertOk()->assertJsonPath('data.enabled',true);$this->getJson($public)->assertOk()->assertJsonPath('data.name','Spotlight car')->assertJsonMissingPath('data.plate')->assertJsonMissingPath('data.odometer');
  $v->update(['status'=>'maintenance']);$this->getJson($public)->assertOk()->assertJsonPath('data',null);$this->putJson($admin,['enabled'=>false,'vehicle_id'=>null],$h)->assertOk()->assertJsonPath('data.enabled',false);
 }
}
