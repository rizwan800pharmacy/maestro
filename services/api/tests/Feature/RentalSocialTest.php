<?php
namespace Tests\Feature;
use App\Models\{Organization,User,RentalVehicle,SocialAccount};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class RentalSocialTest extends TestCase {
 use RefreshDatabase;
 public function test_vehicle_draft_has_photo_and_separate_tracked_links_without_publishing():void {
  config(['rental.public_url'=>'https://maestroren.omniservex.com']);
  $u=User::factory()->create();$org=Organization::create(['name'=>'Maestro','type'=>'platform','status'=>'active']);$org->memberships()->create(['user_id'=>$u->id,'role_key'=>'platform_admin','status'=>'active']);$h=['Authorization'=>'Bearer '.$u->createToken('test')->plainTextToken,'X-Organization-ID'=>$org->public_id];
  $v=RentalVehicle::create(['reference'=>'CAR-1','name'=>'BMW','brand'=>'BMW','year'=>2025,'category'=>'Luxury','branch'=>'Dubai','plate'=>'DEMO-1','color'=>'Black','seats'=>5,'daily_rate'=>100,'weekly_rate'=>600,'monthly_rate'=>2000,'deposit'=>1000,'image_url'=>'/assets/maestro/bmw.jpg','status'=>'available']);
  $accounts=[];foreach(['facebook','instagram'] as $provider)$accounts[]=SocialAccount::create(['provider'=>$provider,'name'=>$provider,'provider_account_id'=>'demo-'.$provider,'credential_reference'=>'env:DEMO','status'=>'active','created_by'=>$u->id]);
  $this->postJson('/api/v1/admin/social/vehicles/'.$v->public_id,['account_ids'=>array_map(fn($a)=>$a->public_id,$accounts)],$h)->assertCreated()->assertJsonPath('data.status','draft')->assertJsonCount(2,'data.variants');
  $this->assertDatabaseHas('media_assets',['source_url'=>'https://maestroren.omniservex.com/assets/maestro/bmw.jpg']);
  $this->assertDatabaseCount('social_publish_attempts',0);
  $this->assertStringContainsString('utm_source=facebook',\App\Models\SocialPostVariant::where('social_account_id',$accounts[0]->id)->value('link_url'));
 }
}
