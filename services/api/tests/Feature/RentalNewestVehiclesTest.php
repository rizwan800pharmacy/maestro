<?php
namespace Tests\Feature;
use App\Models\RentalVehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class RentalNewestVehiclesTest extends TestCase {
 use RefreshDatabase;
 public function test_new_arrivals_are_ordered_by_when_the_vehicle_was_added(): void {
  $base=['brand'=>'Maestro','year'=>2025,'category'=>'Economy','branch'=>'Dubai','color'=>'White','seats'=>5,'weekly_rate'=>500,'monthly_rate'=>1800,'deposit'=>1000,'image_url'=>'/assets/maestro/suzuki.jpg','status'=>'available'];
  $old=RentalVehicle::create([...$base,'reference'=>'OLD','name'=>'Older','plate'=>'OLD','daily_rate'=>100]);
  $new=RentalVehicle::create([...$base,'reference'=>'NEW','name'=>'Newer','plate'=>'NEW','daily_rate'=>200]);
  $old->update(['created_at'=>now()->subDay()]);
  $this->getJson('/api/v1/rental/vehicles?sort=newest')->assertOk()->assertJsonPath('data.0.id',$new->public_id)->assertJsonPath('data.1.id',$old->public_id);
  $this->getJson('/api/v1/rental/vehicles')->assertOk()->assertJsonPath('data.0.id',$old->public_id);
 }
}
