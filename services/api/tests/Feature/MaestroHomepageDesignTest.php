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
 public function test_featured_vehicle_requires_permission_and_never_exposes_private_fields():void {
  $v=\App\Models\RentalVehicle::create(['reference'=>'SPOT','name'=>'Spotlight car','brand'=>'BMW','year'=>2025,'category'=>'Luxury','branch'=>'Dubai','plate'=>'PRIVATE-123','color'=>'White','seats'=>5,'daily_rate'=>200,'weekly_rate'=>1200,'monthly_rate'=>4000,'deposit'=>1000,'image_url'=>'/assets/maestro/bmw.jpg','status'=>'available']);
  $public='/api/v1/public/homepage-featured-vehicle';$admin='/api/v1/admin/homepage-featured-vehicle';$this->getJson($public)->assertOk()->assertJsonPath('data',null);$this->putJson($admin,['enabled'=>true,'vehicle_id'=>$v->public_id])->assertUnauthorized();
  $u=User::factory()->create();$o=Organization::create(['name'=>'Maestro','type'=>'platform','status'=>'active']);$o->memberships()->create(['user_id'=>$u->id,'role_key'=>'platform_admin','status'=>'active']);$h=['Authorization'=>'Bearer '.$u->createToken('test')->plainTextToken,'X-Organization-ID'=>$o->public_id];
  $this->putJson($admin,['enabled'=>true,'vehicle_id'=>'invalid'],$h)->assertUnprocessable();$this->putJson($admin,['enabled'=>true,'vehicle_id'=>$v->public_id],$h)->assertOk()->assertJsonPath('data.enabled',true);$this->getJson($public)->assertOk()->assertJsonPath('data.name','Spotlight car')->assertJsonMissingPath('data.plate')->assertJsonMissingPath('data.odometer');
  $v->update(['status'=>'maintenance']);$this->getJson($public)->assertOk()->assertJsonPath('data',null);$this->putJson($admin,['enabled'=>false,'vehicle_id'=>null],$h)->assertOk()->assertJsonPath('data.enabled',false);
 }
}
