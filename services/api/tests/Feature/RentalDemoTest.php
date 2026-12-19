<?php
namespace Tests\Feature;
use App\Models\{RentalVehicle,RentalCustomer,CarRental,Organization,User};
use Database\Seeders\MaestroDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class RentalDemoTest extends TestCase {
 use RefreshDatabase;
 private function fleet():RentalVehicle {
  return RentalVehicle::create(['reference'=>'CAR-1','name'=>'Nissan Patrol','brand'=>'Nissan','year'=>2025,'category'=>'SUV','branch'=>'Dubai','plate'=>'DEMO-1','color'=>'White','seats'=>7,'daily_rate'=>100,'weekly_rate'=>600,'monthly_rate'=>2000,'deposit'=>1000,'image_url'=>'/assets/maestro/patrol.jpg','status'=>'available']);
 }
 private function requestData(RentalVehicle $v):array {
  return ['vehicle_id'=>$v->public_id,'name'=>'Demo Customer','phone'=>'971500000900','pickup_date'=>now()->addDays(2)->toDateString(),'return_date'=>now()->addDays(5)->toDateString(),'pickup_location'=>'Dubai branch','consent'=>true];
 }
 private function adminHeaders():array {
  $u=User::factory()->create();$o=Organization::create(['name'=>'Maestro','type'=>'platform','status'=>'active']);$o->memberships()->create(['user_id'=>$u->id,'role_key'=>'platform_admin','status'=>'active']);return ['Authorization'=>'Bearer '.$u->createToken('test')->plainTextToken,'X-Organization-ID'=>$o->public_id];
 }
 public function test_whatsapp_enquiry_creates_vehicle_lead_without_booking():void {
  $v=$this->fleet();$user=User::factory()->create();
  $form=\App\Models\MarketingForm::create(['slug'=>'rental-enquiry','name'=>'Rental requests','status'=>'published','current_version'=>1,'created_by'=>$user->id]);
  $form->versions()->create(['version'=>1,'fields'=>[],'consent_text'=>'I agree','success_message'=>'Thanks','created_by'=>$user->id]);
  \App\Models\PlatformSetting::updateOrCreate(['group'=>'integrations','key'=>'channels'],['value'=>['whatsapp_business_phone'=>'15551740914']]);
  $data=['vehicle_id'=>$v->public_id,'attribution'=>['utm_source'=>'facebook','utm_campaign'=>'demo']];
  $this->postJson('/api/v1/rental/whatsapp-enquiries',['attribution'=>$data['attribution']])->assertUnprocessable();
  $result=$this->postJson('/api/v1/rental/whatsapp-enquiries',$data)->assertCreated()->assertJsonPath('data.phone','15551740914');
  $lead=\App\Models\CrmLead::where('public_id',$result->json('data.reference'))->firstOrFail();
  $this->assertSame($v->public_id,$lead->data['vehicle_id']);$this->assertSame('Nissan Patrol',$lead->data['vehicle_name']);$this->assertSame('facebook',$lead->attribution['utm_source']);$this->assertNull($lead->phone);$this->assertSame('unconfirmed',$lead->data['whatsapp_status']);$this->assertDatabaseCount('car_rentals',0);
 }
 public function test_seed_is_repeatable_and_contains_demo_fleet_customers_rentals():void {
  $this->seed(MaestroDemoSeeder::class);$this->seed(MaestroDemoSeeder::class);$this->assertDatabaseCount('rental_vehicles',10);$this->assertDatabaseCount('rental_customers',8);$this->assertDatabaseCount('car_rentals',9);
  $this->getJson('/api/v1/rental/vehicles')->assertOk()->assertJsonCount(9,'data');
 }
 public function test_public_request_calculates_rates_and_blocks_overlap_but_allows_adjacent_dates():void {
  $v=$this->fleet();$d=$this->requestData($v);
  $created=$this->postJson('/api/v1/rental/requests',[...$d,'total_amount'=>1,'deposit'=>0])->assertCreated()->assertJsonPath('data.status','requested')->assertJsonPath('data.deposit',1000);
  $b=CarRental::first();$this->assertEquals(315,$b->total_amount);$this->assertEquals(15,$b->tax_amount);
  $this->postJson('/api/v1/rental/requests',$d)->assertUnprocessable();
  $this->getJson('/api/v1/rental/vehicles?'.http_build_query(['pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date']]))->assertOk()->assertJsonCount(0,'data');
  $this->postJson('/api/v1/rental/requests',[...$d,'pickup_date'=>$d['return_date'],'return_date'=>now()->addDays(7)->toDateString()])->assertCreated();
 }
 public function test_invalid_dates_maintenance_and_missing_consent_are_rejected():void {
  $v=$this->fleet();$d=$this->requestData($v);
  $this->postJson('/api/v1/rental/requests',[...$d,'return_date'=>$d['pickup_date']])->assertUnprocessable();
  $this->postJson('/api/v1/rental/requests',[...$d,'consent'=>false])->assertUnprocessable();
  $this->getJson('/api/v1/rental/vehicles?pickup_date='.$d['pickup_date'])->assertUnprocessable();
  $this->getJson('/api/v1/rental/vehicles?pickup_date='.$d['pickup_date'].'&return_date='.now()->addDays(400)->toDateString())->assertUnprocessable();
  $v->update(['status'=>'maintenance']);$this->postJson('/api/v1/rental/requests',$d)->assertUnprocessable();
 }
 public function test_booking_phone_accepts_common_formatting_and_rejects_invalid_input():void {
  $v=$this->fleet();$data=$this->requestData($v);
  foreach(['+971 50 BAD 0900','++971500000900','+971 12','+971500000900 ext 3'] as $invalid) $this->postJson('/api/v1/rental/requests',[...$data,'phone'=>$invalid])->assertUnprocessable()->assertJsonValidationErrors('phone');
  $this->assertDatabaseCount('rental_customers',0);
  $this->postJson('/api/v1/rental/requests',[...$data,'phone'=>'+971 (50) 000-0900'])->assertCreated();
  $this->assertDatabaseHas('rental_customers',['phone'=>'971500000900']);
  $this->postJson('/api/v1/rental/requests',[...$data,'phone'=>'971500000900','pickup_date'=>$data['return_date'],'return_date'=>now()->addDays(7)->toDateString()])->assertCreated();
  $this->assertDatabaseCount('rental_customers',1);
 }
 public function test_public_inventory_filters_and_excludes_private_fleet_fields():void {
  $v=$this->fleet();$this->getJson('/api/v1/rental/vehicles?q=nissan&category=SUV&branch=Dubai&max_daily_rate=100')->assertOk()->assertJsonCount(1,'data')->assertJsonMissingPath('data.0.plate')->assertJsonMissingPath('data.0.odometer');
  $this->getJson('/api/v1/rental/vehicles?max_daily_rate=99')->assertJsonCount(0,'data');
 }
 public function test_vehicle_gallery_can_be_saved_and_exposed_without_private_vehicle_fields():void {
  $v=$this->fleet();$headers=$this->adminHeaders();
  $data=['reference'=>$v->reference,'name'=>$v->name,'brand'=>$v->brand,'year'=>$v->year,'category'=>$v->category,'branch'=>$v->branch,'plate'=>$v->plate,'color'=>$v->color,'seats'=>$v->seats,'daily_rate'=>100,'weekly_rate'=>600,'monthly_rate'=>2000,'deposit'=>1000,'image_url'=>'/assets/maestro/patrol.jpg','image_gallery'=>['https://example.com/side.jpg','https://example.com/rear.jpg'],'video_url'=>'https://example.com/car.mp4','status'=>'available'];
  $this->putJson('/api/v1/rental/admin/vehicles/'.$v->public_id,$data,$headers)->assertOk();
  $this->getJson('/api/v1/rental/vehicles')->assertOk()->assertJsonPath('data.0.image_gallery.1','https://example.com/rear.jpg')->assertJsonPath('data.0.video_url','https://example.com/car.mp4')->assertJsonMissingPath('data.0.plate');
  $this->putJson('/api/v1/rental/admin/vehicles/'.$v->public_id,[...$data,'video_url'=>'javascript:alert(1)'],$headers)->assertUnprocessable();
 }
 public function test_uploaded_vehicle_photo_is_accessible_through_the_public_media_route():void {
  \Illuminate\Support\Facades\Storage::fake('public');$headers=$this->adminHeaders();
  $path=tempnam(sys_get_temp_dir(),'maestro-photo-');
  file_put_contents($path,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/aWQAAAAASUVORK5CYII='));
  try{$file=new \Illuminate\Http\UploadedFile($path,'photo.png','image/png',null,true);$response=$this->postJson('/api/v1/admin/cms/media',['file'=>$file,'alt_text'=>'Vehicle photograph'],$headers)->assertCreated();$id=$response->json('data.id');$this->get('/api/v1/media/'.$id.'/file')->assertOk();}finally{@unlink($path);}
 }
 public function test_admin_and_support_records_require_authorization():void {
  $this->getJson('/api/v1/rental/admin/dashboard')->assertUnauthorized();
  config(['services.support.integration_token'=>'test-secret']);
  $this->getJson('/api/v1/rental/support/customer?phone=971500000900')->assertUnauthorized();
  $this->getJson('/api/v1/rental/support/vehicles',['X-Support-Integration-Token'=>'test-secret'])->assertOk();
  $headers=$this->adminHeaders();$this->getJson('/api/v1/rental/admin/dashboard',$headers)->assertOk();
  $this->app['auth']->forgetGuards();$other=User::factory()->create();$headers['Authorization']='Bearer '.$other->createToken('outsider')->plainTextToken;$this->getJson('/api/v1/rental/admin/dashboard',$headers)->assertForbidden();
 }
 public function test_rental_confirmation_requires_verified_license_and_valid_transition():void {
  $v=$this->fleet();$this->postJson('/api/v1/rental/requests',$this->requestData($v))->assertCreated();$b=CarRental::first();$h=$this->adminHeaders();
  $this->patchJson('/api/v1/rental/admin/rentals/'.$b->public_id,['status'=>'confirmed'],$h)->assertUnprocessable();
  $this->putJson('/api/v1/rental/admin/customers/'.$b->customer->public_id,['name'=>'Demo Customer','phone'=>'+971500000900','type'=>'resident','verification_status'=>'verified','license_number'=>'DEMO-LICENSE','license_expires_at'=>now()->addYear()->toDateString()],$h)->assertOk()->assertJsonPath('data.phone','971500000900');
  foreach(['confirmed','active'] as $status)$this->patchJson('/api/v1/rental/admin/rentals/'.$b->public_id,['status'=>$status],$h)->assertOk()->assertJsonPath('data.status',$status);
  $branch=\App\Models\RentalLocation::where('name','Dubai')->firstOrFail();
  $this->postJson('/api/v1/rental/admin/rentals/'.$b->public_id.'/return',['actual_return_branch_id'=>$branch->public_id,'odometer'=>0,'fuel_percent'=>50,'damage_reported'=>false,'safe_to_rent'=>true],$h)->assertOk()->assertJsonPath('data.status','completed');
  $this->patchJson('/api/v1/rental/admin/rentals/'.$b->public_id,['status'=>'active'],$h)->assertUnprocessable();
 }
 public function test_weekly_and_monthly_quotes_use_explicit_blocks():void {
  $v=$this->fleet();$d=$this->requestData($v);$d['return_date']=now()->addDays(10)->toDateString();
  $this->getJson('/api/v1/rental/vehicles?'.http_build_query(['pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date'],'rate_period'=>'weekly']))->assertOk()->assertJsonPath('data.0.quote.total_amount',1260);
 }
 public function test_seasonal_daily_prices_apply_by_day_and_are_snapshotted_for_the_request():void {
  $v=$this->fleet();$h=$this->adminHeaders();$data=$this->requestData($v);$start=now()->addDays(3)->toDateString();$end=now()->addDays(5)->toDateString();$path='/api/v1/rental/admin/vehicles/'.$v->public_id.'/season-rates';
  $this->postJson($path,['name'=>'Peak','start_date'=>$start,'end_date'=>$end,'daily_rate'=>'150.25'])->assertUnauthorized();
  $rate=$this->postJson($path,['name'=>'Peak','start_date'=>$start,'end_date'=>$end,'daily_rate'=>'150.25'],$h)->assertCreated()->json('data.public_id');
  $this->postJson($path,['name'=>'Overlap','start_date'=>$start,'end_date'=>$end,'daily_rate'=>180],$h)->assertUnprocessable();
  $q=http_build_query(['ids'=>$v->public_id,'pickup_date'=>$data['pickup_date'],'return_date'=>$data['return_date']]);
  $this->getJson('/api/v1/rental/vehicles?'.$q)->assertOk()->assertJsonPath('data.0.quote.subtotal',400.5)->assertJsonPath('data.0.quote.tax_amount',20.03)->assertJsonPath('data.0.quote.total_amount',420.53)->assertJsonCount(2,'data.0.quote.segments');
  $this->postJson('/api/v1/rental/requests',$data)->assertCreated();$rental=CarRental::firstOrFail();$this->assertEquals(420.53,$rental->total_amount);$this->assertEquals(150.25,$rental->price_snapshot['segments'][1]['daily_rate']);
  $this->patchJson($path.'/'.$rate,['active'=>false],$h)->assertOk();$this->assertEquals(420.53,$rental->fresh()->price_snapshot['total_amount']);
  $adjacent=[...$data,'pickup_date'=>$data['return_date'],'return_date'=>now()->addDays(6)->toDateString()];$this->postJson('/api/v1/rental/requests',$adjacent)->assertCreated();$this->assertEquals(105,CarRental::where('id','!=',$rental->id)->firstOrFail()->total_amount);
 }
 public function test_duration_discount_uses_highest_eligible_tier_before_tax_and_preserves_snapshot():void {
  $v=$this->fleet();$h=$this->adminHeaders();$path='/api/v1/rental/admin/vehicles/'.$v->public_id.'/duration-discounts';
  $this->postJson($path,['minimum_days'=>3,'percentage'=>'10.00'])->assertUnauthorized();
  $tier=$this->postJson($path,['minimum_days'=>3,'percentage'=>'10.00'],$h)->assertCreated()->json('data.public_id');
  $this->postJson($path,['minimum_days'=>5,'percentage'=>'12.50'],$h)->assertCreated();
  $this->postJson($path,['minimum_days'=>3,'percentage'=>20],$h)->assertUnprocessable();
  $data=$this->requestData($v);$data['return_date']=now()->addDays(7)->toDateString();
  $q=http_build_query(['ids'=>$v->public_id,'pickup_date'=>$data['pickup_date'],'return_date'=>$data['return_date']]);
  $this->getJson('/api/v1/rental/vehicles?'.$q)->assertOk()->assertJsonPath('data.0.quote.discount_amount',62.5)->assertJsonPath('data.0.quote.tax_amount',21.88)->assertJsonPath('data.0.quote.total_amount',459.38);
  $this->postJson('/api/v1/rental/requests',$data)->assertCreated();$rental=CarRental::firstOrFail();$this->assertEquals(12.5,$rental->price_snapshot['discount_percentage']);$this->assertEquals(459.38,$rental->total_amount);
  $this->patchJson($path.'/'.$tier,['active'=>false],$h)->assertOk();$this->assertEquals(62.5,$rental->fresh()->price_snapshot['discount_amount']);
  $weekly=http_build_query(['ids'=>$v->public_id,'pickup_date'=>now()->addDays(10)->toDateString(),'return_date'=>now()->addDays(17)->toDateString(),'rate_period'=>'weekly']);
  $this->getJson('/api/v1/rental/vehicles?'.$weekly)->assertOk()->assertJsonPath('data.0.quote.discount_amount',0)->assertJsonPath('data.0.quote.total_amount',630);
  $this->postJson('/api/v1/rental/admin/vehicles/'.$v->public_id.'/season-rates',['name'=>'Season','start_date'=>now()->addDays(20)->toDateString(),'end_date'=>now()->addDays(22)->toDateString(),'daily_rate'=>'150.00'],$h)->assertCreated();
  $mixed=http_build_query(['ids'=>$v->public_id,'pickup_date'=>now()->addDays(19)->toDateString(),'return_date'=>now()->addDays(22)->toDateString()]);
  $this->getJson('/api/v1/rental/vehicles?'.$mixed)->assertOk()->assertJsonPath('data.0.quote.subtotal',400)->assertJsonPath('data.0.quote.discount_amount',0);
  $this->patchJson($path.'/'.$tier,['active'=>true],$h)->assertOk();
  $this->getJson('/api/v1/rental/vehicles?'.$mixed)->assertOk()->assertJsonPath('data.0.quote.discount_amount',40)->assertJsonPath('data.0.quote.total_amount',378);
 }
 public function test_one_way_fee_is_quoted_waived_and_snapshotted():void {
  $v=$this->fleet();$h=$this->adminHeaders();$origin=\App\Models\RentalLocation::where('name','Dubai')->firstOrFail();$destination=\App\Models\RentalLocation::where('name','Abu Dhabi')->firstOrFail();$path='/api/v1/rental/admin/location-fees';
  $rule=['origin_id'=>$origin->public_id,'destination_id'=>$destination->public_id,'amount'=>'50.00','waive_minimum_days'=>5];
  $this->postJson($path,$rule)->assertUnauthorized();$fee=$this->postJson($path,$rule,$h)->assertCreated()->json('data.public_id');$this->postJson($path,$rule,$h)->assertUnprocessable();
  $data=[...$this->requestData($v),'return_branch_id'=>$destination->public_id];$q=http_build_query(['ids'=>$v->public_id,'pickup_date'=>$data['pickup_date'],'return_date'=>$data['return_date'],'return_branch_id'=>$destination->public_id]);
  $this->getJson('/api/v1/rental/vehicles?'.$q)->assertOk()->assertJsonPath('data.0.quote.location_fee.amount',50)->assertJsonPath('data.0.quote.total_amount',367.5);
  $this->postJson('/api/v1/rental/requests',$data)->assertCreated()->assertJsonPath('data.total_amount',367.5);$rental=CarRental::firstOrFail();$this->assertSame('configured',$rental->price_snapshot['location_fee']['status']);
  $long=http_build_query(['ids'=>$v->public_id,'pickup_date'=>now()->addDays(10)->toDateString(),'return_date'=>now()->addDays(15)->toDateString(),'return_branch_id'=>$destination->public_id]);$this->getJson('/api/v1/rental/vehicles?'.$long)->assertOk()->assertJsonPath('data.0.quote.location_fee.status','waived')->assertJsonPath('data.0.quote.location_fee.amount',0);
  $delivery=$long.'&'.http_build_query(['pickup_location'=>'Hotel delivery (confirm with team)']);$this->getJson('/api/v1/rental/vehicles?'.$delivery)->assertOk()->assertJsonPath('data.0.quote.pickup_fee_status','confirmation_required')->assertJsonPath('data.0.quote.location_fee.status','confirmation_required');
  $this->patchJson($path.'/'.$fee,['active'=>false],$h)->assertOk();$this->assertEquals(50,$rental->fresh()->price_snapshot['location_fee']['amount']);$this->getJson('/api/v1/rental/vehicles?'.$long)->assertOk()->assertJsonPath('data.0.quote.location_fee.status','confirmation_required');
 }
 public function test_quote_fingerprint_rejects_changed_price_without_creating_a_request():void {
  $vehicle=$this->fleet();$data=$this->requestData($vehicle);$query=http_build_query(['ids'=>$vehicle->public_id,'pickup_date'=>$data['pickup_date'],'return_date'=>$data['return_date'],'pickup_location'=>$data['pickup_location']]);
  $fingerprint=$this->getJson('/api/v1/rental/vehicles?'.$query)->assertOk()->json('data.0.quote.fingerprint');
  $vehicle->update(['daily_rate'=>200]);
  $this->postJson('/api/v1/rental/requests',[...$data,'quote_fingerprint'=>$fingerprint])->assertUnprocessable()->assertJsonValidationErrors('quote_fingerprint');
  $this->assertDatabaseCount('car_rentals',0);$this->assertDatabaseCount('rental_customers',0);
  $new=$this->getJson('/api/v1/rental/vehicles?'.$query)->assertOk()->json('data.0.quote.fingerprint');$this->assertNotSame($fingerprint,$new);
  $this->postJson('/api/v1/rental/requests',[...$data,'quote_fingerprint'=>$new])->assertCreated()->assertJsonPath('data.total_amount',630);
 }
 public function test_quote_fingerprint_is_bound_to_dates_and_locations():void {
  $v=$this->fleet();$data=$this->requestData($v);$query=http_build_query(['ids'=>$v->public_id,'pickup_date'=>$data['pickup_date'],'return_date'=>$data['return_date'],'pickup_location'=>$data['pickup_location']]);$fingerprint=$this->getJson('/api/v1/rental/vehicles?'.$query)->assertOk()->json('data.0.quote.fingerprint');
  $this->postJson('/api/v1/rental/requests',[...$data,'pickup_location'=>'Hotel delivery (confirm with team)','quote_fingerprint'=>$fingerprint])->assertUnprocessable()->assertJsonValidationErrors('quote_fingerprint');
  $this->assertDatabaseCount('car_rentals',0);
 }
 public function test_promotions_apply_once_by_scope_and_date_and_preserve_snapshot():void {
  $v=$this->fleet();$h=$this->adminHeaders();$data=$this->requestData($v);$path='/api/v1/rental/admin/promotions';
  $base=['name'=>'Fleet offer','scope'=>'all','start_date'=>$data['pickup_date'],'end_date'=>$data['return_date'],'minimum_days'=>2,'percentage'=>10,'priority'=>0];
  $this->postJson($path,$base)->assertUnauthorized();
  $this->getJson($path.'/targets')->assertUnauthorized();$this->getJson($path.'/targets',$h)->assertOk()->assertJsonPath('data.0.public_id',$v->public_id)->assertJsonMissingPath('data.0.plate');
  $this->postJson($path,[...$base,'scope'=>'brand','scope_value'=>'Unknown brand'],$h)->assertUnprocessable()->assertJsonValidationErrors('scope_value');
  $all=$this->postJson($path,$base,$h)->assertCreated()->assertJsonPath('data.active',false)->json('data.public_id');
  $category=$this->postJson($path,[...$base,'name'=>'SUV offer','scope'=>'category','scope_value'=>'SUV','percentage'=>5],$h)->assertCreated()->json('data.public_id');
  $this->putJson($path.'/'.$category,[...$base,'name'=>'SUV offer','scope'=>'category','scope_value'=>'SUV','percentage'=>5],$h)->assertOk();
  $this->assertDatabaseHas('audit_logs',['action'=>'rental.promotion.edited','resource_id'=>$category]);
  foreach([$all,$category] as $id)$this->patchJson($path.'/'.$id,['active'=>true],$h)->assertOk();
  $preview=['vehicle_id'=>$v->public_id,'pickup_date'=>$data['pickup_date'],'return_date'=>$data['return_date']];
  $this->app['auth']->forgetGuards();$this->postJson($path.'/preview',$preview)->assertUnauthorized();
  $this->postJson($path.'/preview',$preview,$h)->assertOk()->assertJsonPath('data.quote.promotion.name','SUV offer')->assertJsonPath('data.quote.total_amount',299.25)->assertJsonPath('meta.availability_checked',false);
  $this->assertDatabaseCount('car_rentals',0);
  $this->postJson($path.'/preview',[...$preview,'return_date'=>$data['pickup_date']],$h)->assertUnprocessable();
  $this->putJson($path.'/'.$category,[...$base,'name'=>'Changed','scope'=>'category','scope_value'=>'SUV','percentage'=>20],$h)->assertUnprocessable()->assertJsonValidationErrors('active');
  $q=http_build_query(['ids'=>$v->public_id,'pickup_date'=>$data['pickup_date'],'return_date'=>$data['return_date'],'pickup_location'=>$data['pickup_location']]);
  $quote=$this->getJson('/api/v1/rental/vehicles?'.$q)->assertOk()->assertJsonPath('data.0.quote.discount_percentage',5)->assertJsonPath('data.0.quote.promotion.name','SUV offer')->assertJsonPath('data.0.quote.total_amount',299.25);
  $this->postJson('/api/v1/rental/requests',[...$data,'quote_fingerprint'=>$quote->json('data.0.quote.fingerprint')])->assertCreated();$this->assertSame('SUV offer',CarRental::firstOrFail()->price_snapshot['promotion']['name']);
  $this->patchJson($path.'/'.$category,['active'=>false],$h)->assertOk();$this->putJson($path.'/'.$category,[...$base,'name'=>'Changed','scope'=>'category','scope_value'=>'SUV','percentage'=>20],$h)->assertOk();$this->assertSame('SUV offer',CarRental::firstOrFail()->price_snapshot['promotion']['name']);
  $outside=http_build_query(['ids'=>$v->public_id,'pickup_date'=>$data['return_date'],'return_date'=>now()->addDays(7)->toDateString()]);$this->getJson('/api/v1/rental/vehicles?'.$outside)->assertOk()->assertJsonPath('data.0.quote.discount_amount',0);
 }
 public function test_coupon_is_validated_quoted_and_consumed_once():void {
  $v=$this->fleet();$h=$this->adminHeaders();$data=$this->requestData($v);$path='/api/v1/rental/admin/coupons';$today=now('Asia/Dubai')->toDateString();
  $c=['code'=>'SAVE10','name'=>'Welcome','percentage'=>10,'start_date'=>$today,'end_date'=>$today,'max_uses'=>1];$this->postJson($path,$c)->assertUnauthorized();$id=$this->postJson($path,$c,$h)->assertCreated()->assertJsonPath('data.active',false)->json('data.public_id');
  $this->putJson($path.'/'.$id,[...$c,'discount_type'=>'percentage'],$h)->assertOk()->assertJsonPath('data.code','SAVE10');$this->assertDatabaseHas('audit_logs',['action'=>'rental.coupon.edited','resource_id'=>$id]);
  $this->patchJson($path.'/'.$id,['active'=>true],$h)->assertOk();$query=http_build_query(['ids'=>$v->public_id,'pickup_date'=>$data['pickup_date'],'return_date'=>$data['return_date'],'pickup_location'=>$data['pickup_location'],'coupon_code'=>'save10']);
  $preview=['vehicle_id'=>$v->public_id,'pickup_date'=>$data['pickup_date'],'return_date'=>$data['return_date'],'coupon_code'=>'save10'];$this->postJson('/api/v1/rental/admin/promotions/preview',$preview,$h)->assertOk()->assertJsonPath('data.quote.coupon.code','SAVE10')->assertJsonPath('data.quote.total_amount',283.5);$this->assertDatabaseHas('rental_coupons',['code'=>'SAVE10','used_count'=>0]);
  $this->putJson($path.'/'.$id,[...$c,'discount_type'=>'percentage'],$h)->assertUnprocessable()->assertJsonValidationErrors('active');
  $q=$this->getJson('/api/v1/rental/vehicles?'.$query)->assertOk()->assertJsonPath('data.0.quote.coupon.code','SAVE10')->assertJsonPath('data.0.quote.total_amount',283.5);$this->assertDatabaseHas('rental_coupons',['code'=>'SAVE10','used_count'=>0]);
  $this->postJson('/api/v1/rental/requests',[...$data,'coupon_code'=>'save10','quote_fingerprint'=>$q->json('data.0.quote.fingerprint')])->assertCreated()->assertJsonPath('data.total_amount',283.5);$this->assertDatabaseHas('rental_coupons',['code'=>'SAVE10','used_count'=>1]);$this->assertSame('SAVE10',CarRental::firstOrFail()->price_snapshot['coupon']['code']);
  $other=[...$data,'pickup_date'=>$data['return_date'],'return_date'=>now()->addDays(7)->toDateString(),'coupon_code'=>'SAVE10'];$this->postJson('/api/v1/rental/requests',$other)->assertUnprocessable()->assertJsonValidationErrors('coupon_code');$this->assertDatabaseCount('car_rentals',1);
 }
 public function test_coupon_applies_to_seasonal_rental_and_does_not_stack_with_automatic_discounts():void {
  $v=$this->fleet();$h=$this->adminHeaders();$d=$this->requestData($v);$today=now('Asia/Dubai')->toDateString();
  $this->postJson('/api/v1/rental/admin/vehicles/'.$v->public_id.'/season-rates',['name'=>'Peak','start_date'=>$d['pickup_date'],'end_date'=>$d['return_date'],'daily_rate'=>200],$h)->assertCreated();
  $this->postJson('/api/v1/rental/admin/vehicles/'.$v->public_id.'/duration-discounts',['minimum_days'=>2,'percentage'=>20],$h)->assertCreated();
  $path='/api/v1/rental/admin/coupons';$id=$this->postJson($path,['code'=>'TEN','name'=>'Ten percent','percentage'=>10,'start_date'=>$today,'end_date'=>$today],$h)->assertCreated()->json('data.public_id');$this->patchJson($path.'/'.$id,['active'=>true],$h)->assertOk();
  $q=http_build_query(['ids'=>$v->public_id,'pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date'],'coupon_code'=>'TEN']);$this->getJson('/api/v1/rental/vehicles?'.$q)->assertOk()->assertJsonPath('data.0.quote.subtotal',600)->assertJsonPath('data.0.quote.discount_amount',60)->assertJsonPath('data.0.quote.discount_minimum_days',null)->assertJsonPath('data.0.quote.total_amount',567);
 }
 public function test_stale_coupon_quote_does_not_consume_a_use_or_create_a_request():void {
  $v=$this->fleet();$d=$this->requestData($v);$today=now('Asia/Dubai')->toDateString();
  \App\Models\RentalCoupon::create(['code'=>'REVIEW10','name'=>'Review offer','discount_type'=>'percentage','percentage'=>10,'start_date'=>$today,'end_date'=>$today,'max_uses'=>1,'used_count'=>0,'active'=>true]);
  $query=http_build_query(['ids'=>$v->public_id,'pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date'],'pickup_location'=>$d['pickup_location'],'coupon_code'=>'REVIEW10']);
  $fingerprint=$this->getJson('/api/v1/rental/vehicles?'.$query)->assertOk()->json('data.0.quote.fingerprint');
  $v->update(['daily_rate'=>120]);
  $this->postJson('/api/v1/rental/requests',[...$d,'coupon_code'=>'REVIEW10','quote_fingerprint'=>$fingerprint])->assertUnprocessable()->assertJsonValidationErrors('quote_fingerprint');
  $this->assertDatabaseHas('rental_coupons',['code'=>'REVIEW10','used_count'=>0]);$this->assertDatabaseCount('car_rentals',0);$this->assertDatabaseCount('rental_customers',0);
 }
 public function test_fixed_coupon_is_capped_at_rental_subtotal():void {
  $v=$this->fleet();$h=$this->adminHeaders();$d=$this->requestData($v);$today=now('Asia/Dubai')->toDateString();$path='/api/v1/rental/admin/coupons';
  $c=['code'=>'FIXED','name'=>'Fixed offer','discount_type'=>'fixed','fixed_amount'=>1000,'start_date'=>$today,'end_date'=>$today];$id=$this->postJson($path,$c,$h)->assertCreated()->assertJsonPath('data.discount_type','fixed')->json('data.public_id');$this->patchJson($path.'/'.$id,['active'=>true],$h)->assertOk();
  $q=http_build_query(['ids'=>$v->public_id,'pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date'],'coupon_code'=>'FIXED']);$this->getJson('/api/v1/rental/vehicles?'.$q)->assertOk()->assertJsonPath('data.0.quote.discount_amount',300)->assertJsonPath('data.0.quote.tax_amount',0)->assertJsonPath('data.0.quote.total_amount',0)->assertJsonPath('data.0.quote.coupon.discount_type','fixed');
  $this->postJson($path,[...$c,'code'=>'BAD','fixed_amount'=>0],$h)->assertUnprocessable();
 }
 public function test_coupon_effective_status_matches_redemption_rules():void {
  $today=now('Asia/Dubai')->startOfDay();$base=['name'=>'Offer','percentage'=>10,'discount_type'=>'percentage','used_count'=>0];
  $inactive=\App\Models\RentalCoupon::create([...$base,'code'=>'INACTIVE','active'=>false,'start_date'=>$today->toDateString(),'end_date'=>$today->toDateString()]);
  $scheduled=\App\Models\RentalCoupon::create([...$base,'code'=>'LATER','active'=>true,'start_date'=>$today->copy()->addDay()->toDateString(),'end_date'=>$today->copy()->addDays(2)->toDateString()]);
  $expired=\App\Models\RentalCoupon::create([...$base,'code'=>'PAST','active'=>true,'start_date'=>$today->copy()->subDays(2)->toDateString(),'end_date'=>$today->copy()->subDay()->toDateString()]);
  $exhausted=\App\Models\RentalCoupon::create([...$base,'code'=>'FULL','active'=>true,'start_date'=>$today->toDateString(),'end_date'=>$today->toDateString(),'max_uses'=>1,'used_count'=>1]);
  $available=\App\Models\RentalCoupon::create([...$base,'code'=>'READY','active'=>true,'start_date'=>$today->toDateString(),'end_date'=>$today->toDateString()]);
  foreach(['inactive'=>$inactive,'scheduled'=>$scheduled,'expired'=>$expired,'exhausted'=>$exhausted,'available'=>$available] as $status=>$item)$this->assertSame($status,$item->effective_status);
  $h=$this->adminHeaders();$this->getJson('/api/v1/rental/admin/coupons',$h)->assertOk()->assertJsonFragment(['code'=>'FULL','effective_status'=>'exhausted']);
 }
 public function test_maintenance_blocks_filter_inventory_and_requests_and_support_calendar():void {
  $v=$this->fleet();$h=$this->adminHeaders();$start=now()->addDays(2)->toDateString();$end=now()->addDays(5)->toDateString();
  $path='/api/v1/rental/admin/vehicles/'.$v->public_id.'/maintenance';
  $this->postJson($path,['start_date'=>$start,'end_date'=>$end,'reason'=>'Scheduled service'])->assertUnauthorized();
  $response=$this->postJson($path,['start_date'=>$start,'end_date'=>$end,'reason'=>'Scheduled service'],$h)->assertCreated();
  $id=$response->json('data.public_id');
  $this->getJson('/api/v1/rental/vehicles?pickup_date='.$start.'&return_date='.$end)->assertOk()->assertJsonCount(0,'data');
  $adjacent=now()->addDays(6)->toDateString();
  $this->getJson('/api/v1/rental/vehicles?pickup_date='.$end.'&return_date='.$adjacent)->assertOk()->assertJsonCount(1,'data');
  $this->postJson('/api/v1/rental/requests',$this->requestData($v))->assertUnprocessable();
  config(['services.support.integration_token'=>'test-secret']);
  $this->getJson('/api/v1/rental/support/vehicles/'.$v->public_id.'/availability?start='.$start.'&end='.$end,['X-Support-Integration-Token'=>'test-secret'])->assertOk()->assertJsonPath('data.blocked.0.start',$start);
  $this->postJson($path,['start_date'=>$start,'end_date'=>$end,'reason'=>'Another service'],$h)->assertUnprocessable();
  $this->deleteJson($path.'/'.$id,[],$h)->assertNoContent();
  $this->postJson('/api/v1/rental/requests',$this->requestData($v))->assertCreated();
  $this->postJson($path,['start_date'=>$start,'end_date'=>$end,'reason'=>'Conflicting service'],$h)->assertUnprocessable();
 }

 public function test_guest_vehicle_enquiry_saves_selected_vehicle_without_creating_booking():void {
  $v=$this->fleet();$user=User::factory()->create();
  $form=\App\Models\MarketingForm::create(['slug'=>'rental-enquiry','name'=>'Rental requests','status'=>'published','current_version'=>1,'created_by'=>$user->id]);
  $form->versions()->create(['version'=>1,'fields'=>[],'consent_text'=>'I agree','success_message'=>'Thanks','created_by'=>$user->id]);
  $data=['name'=>'Sample guest','phone'=>'971500001234','email'=>'guest@example.test','message'=>'Please call me','consent'=>true,'utm_source'=>'facebook','data'=>['vehicle_id'=>$v->public_id,'vehicle_name'=>$v->name,'enquiry_channel'=>'website']];
  $this->postJson('/api/v1/forms/rental-enquiry/submissions',[...$data,'consent'=>false])->assertUnprocessable();
  $dated=[...$data,'data'=>[...$data['data'],'pickup_date'=>'2027-01-10','return_date'=>'2027-01-12']];
  $this->postJson('/api/v1/forms/rental-enquiry/submissions',[...$dated,'data'=>[...$dated['data'],'return_date'=>'2027-01-09']])->assertUnprocessable()->assertJsonValidationErrors('data.return_date');
  $response=$this->postJson('/api/v1/forms/rental-enquiry/submissions',$dated)->assertCreated();
  $lead=\App\Models\CrmLead::where('public_id',$response->json('data.reference'))->firstOrFail();
  $this->assertSame($v->public_id,$lead->data['vehicle_id']);$this->assertSame('2027-01-10',$lead->data['pickup_date']);$this->assertSame('2027-01-12',$lead->data['return_date']);$this->assertSame('facebook',$lead->attribution['utm_source']);$this->assertDatabaseCount('car_rentals',0);
 }

 public function test_contact_enquiry_preserves_subject_and_normalizes_phone():void {
  $user=User::factory()->create();$form=\App\Models\MarketingForm::create(['slug'=>'rental-enquiry','name'=>'Rental requests','status'=>'published','current_version'=>1,'created_by'=>$user->id]);
  $form->versions()->create(['version'=>1,'fields'=>[],'consent_text'=>'I agree','success_message'=>'Thanks','created_by'=>$user->id]);
  $data=['name'=>'Sample Guest','phone'=>'+971 (50) 000-1234','message'=>'Business enquiry','consent'=>true,'data'=>['enquiry_channel'=>'website_contact','subject'=>'business']];
  $response=$this->postJson('/api/v1/forms/rental-enquiry/submissions',$data)->assertCreated();
  $lead=\App\Models\CrmLead::where('public_id',$response->json('data.reference'))->firstOrFail();
  $this->assertSame('business',$lead->data['subject']);$this->assertSame('971500001234',$lead->phone);
  $this->postJson('/api/v1/forms/rental-enquiry/submissions',[...$data,'phone'=>'+971 BAD 1234'])->assertUnprocessable()->assertJsonValidationErrors('phone');
 }

 public function test_temporary_holds_expire_and_release_the_vehicle_but_legacy_requests_remain():void {
  config(['rental.hold_minutes'=>30]);$v=$this->fleet();$data=$this->requestData($v);
  $response=$this->postJson('/api/v1/rental/requests',$data)->assertCreated()->assertJsonPath('data.status','requested');
  $this->assertNotNull($response->json('data.hold_expires_at'));
  $rental=CarRental::first();$this->assertEquals(now()->addMinutes(30)->timestamp,$rental->hold_expires_at->timestamp);
  $this->travel(31)->minutes();
  $this->artisan('maestro:expire-rental-holds')->assertSuccessful();
  $this->assertSame('expired',$rental->fresh()->status);
  $this->getJson('/api/v1/rental/vehicles?'.http_build_query(['pickup_date'=>$data['pickup_date'],'return_date'=>$data['return_date']]))->assertOk()->assertJsonCount(1,'data');
  $this->postJson('/api/v1/rental/requests',$data)->assertCreated();
  $legacy=CarRental::where('id','!=',$rental->id)->firstOrFail();$legacy->update(['hold_expires_at'=>null]);
  $this->travel(1)->days();$this->artisan('maestro:expire-rental-holds')->assertSuccessful();
  $this->assertSame('requested',$legacy->fresh()->status);
 }

 public function test_confirmed_rental_does_not_expire_and_expired_request_cannot_be_confirmed():void {
  config(['rental.hold_minutes'=>10]);$v=$this->fleet();$data=$this->requestData($v);$h=$this->adminHeaders();
  $this->postJson('/api/v1/rental/requests',$data)->assertCreated();$rental=CarRental::first();
  $rental->customer->update(['verification_status'=>'verified','license_number'=>'LICENSE','license_expires_at'=>now()->addYear()]);
  $this->patchJson('/api/v1/rental/admin/rentals/'.$rental->public_id,['status'=>'confirmed'],$h)->assertOk();
  $this->travel(11)->minutes();$this->artisan('maestro:expire-rental-holds')->assertSuccessful();
  $this->assertSame('confirmed',$rental->fresh()->status);
  $next=[...$data,'pickup_date'=>$data['return_date'],'return_date'=>now()->addDays(7)->toDateString()];
  $this->postJson('/api/v1/rental/requests',$next)->assertCreated();$pending=CarRental::where('id','!=',$rental->id)->firstOrFail();
  $this->travel(11)->minutes();
  $this->patchJson('/api/v1/rental/admin/rentals/'.$pending->public_id,['status'=>'confirmed'],$h)->assertUnprocessable();
  $this->assertSame('expired',$pending->fresh()->status);
 }

 public function test_hold_duration_is_validated_and_only_changes_new_requests():void {
  config(['rental.hold_minutes'=>60]);$v=$this->fleet();$data=$this->requestData($v);$headers=$this->adminHeaders();
  $this->postJson('/api/v1/rental/requests',$data)->assertCreated();$first=CarRental::first();$deadline=$first->hold_expires_at->timestamp;
  $this->putJson('/api/v1/rental/admin/hold-settings',['minutes'=>30])->assertUnauthorized();
  $this->putJson('/api/v1/rental/admin/hold-settings',['minutes'=>0],$headers)->assertUnprocessable();
  $this->putJson('/api/v1/rental/admin/hold-settings',['minutes'=>30],$headers)->assertOk()->assertJsonPath('data.minutes',30);
  $this->assertDatabaseHas('audit_logs',['action'=>'rental.hold_settings.updated','resource_id'=>'holds']);
  $this->assertSame($deadline,$first->fresh()->hold_expires_at->timestamp);
  $next=[...$data,'pickup_date'=>$data['return_date'],'return_date'=>now()->addDays(7)->toDateString()];
  $this->postJson('/api/v1/rental/requests',$next)->assertCreated();
  $this->assertEquals(now()->addMinutes(30)->timestamp,CarRental::where('id','!=',$first->id)->firstOrFail()->hold_expires_at->timestamp);
 }

 public function test_locations_can_be_managed_and_filter_the_fleet():void {
  $vehicle=$this->fleet();$headers=$this->adminHeaders();
  $this->postJson('/api/v1/rental/admin/locations',['name'=>'Sharjah'])->assertUnauthorized();
  $location=$this->postJson('/api/v1/rental/admin/locations',['name'=>'Sharjah','name_ar'=>'الشارقة'],$headers)->assertCreated()->json('data');
  $this->getJson('/api/v1/rental/locations')->assertOk()->assertJsonFragment(['name'=>'Sharjah','name_ar'=>'الشارقة']);
  $this->getJson('/api/v1/rental/vehicles?branch=Sharjah')->assertOk()->assertJsonCount(0,'data');
  $vehicle->update(['branch'=>'Sharjah']);
  $this->getJson('/api/v1/rental/vehicles?branch=Sharjah')->assertOk()->assertJsonCount(1,'data');
  $path='/api/v1/rental/admin/locations/'.$location['public_id'];
  $this->patchJson($path,['active'=>false],$headers)->assertUnprocessable();
  $vehicle->update(['branch'=>'Dubai']);
  $this->patchJson($path,['active'=>false],$headers)->assertOk();
  $this->getJson('/api/v1/rental/locations')->assertJsonMissing(['name'=>'Sharjah']);
  $this->getJson('/api/v1/rental/vehicles?branch=Sharjah')->assertUnprocessable();
 }

 public function test_one_way_return_branch_is_recorded_and_cannot_be_deactivated_during_a_hold():void {
  $v=$this->fleet();$h=$this->adminHeaders();$branch=\App\Models\RentalLocation::where('name','Abu Dhabi')->firstOrFail();
  $data=[...$this->requestData($v),'return_branch_id'=>$branch->public_id];
  $this->postJson('/api/v1/rental/requests',$data)->assertCreated();
  $rental=CarRental::firstOrFail();$this->assertSame('Dubai',$v->fresh()->branch);
  $this->assertSame($branch->id,$rental->return_branch_id);$this->assertSame('Abu Dhabi branch',$rental->return_location);
  $this->patchJson('/api/v1/rental/admin/locations/'.$branch->public_id,['active'=>false],$h)->assertUnprocessable();
  $rental->update(['status'=>'cancelled']);
  $this->patchJson('/api/v1/rental/admin/locations/'.$branch->public_id,['active'=>false],$h)->assertOk();
  $data['pickup_date']=now()->addDays(7)->toDateString();$data['return_date']=now()->addDays(8)->toDateString();
  $this->postJson('/api/v1/rental/requests',$data)->assertUnprocessable();
 }

 public function test_return_records_actual_branch_and_odometer_without_changing_future_bookings():void {
  $v=$this->fleet();$v->update(['odometer'=>1000]);$h=$this->adminHeaders();$data=$this->requestData($v);
  $this->postJson('/api/v1/rental/requests',$data)->assertCreated();$rental=CarRental::firstOrFail();
  $rental->update(['status'=>'active']);$branch=\App\Models\RentalLocation::where('name','Abu Dhabi')->firstOrFail();
  $next=[...$data,'pickup_date'=>$data['return_date'],'return_date'=>now()->addDays(7)->toDateString()];
  $this->postJson('/api/v1/rental/requests',$next)->assertCreated();
  $path='/api/v1/rental/admin/rentals/'.$rental->public_id.'/return';
  $this->postJson($path,['actual_return_branch_id'=>$branch->public_id,'odometer'=>999,'fuel_percent'=>50,'damage_reported'=>false,'safe_to_rent'=>true],$h)->assertUnprocessable();
  $this->assertSame('Dubai',$v->fresh()->branch);$this->assertSame('active',$rental->fresh()->status);
  $this->patchJson('/api/v1/rental/admin/rentals/'.$rental->public_id,['status'=>'completed'],$h)->assertUnprocessable();
  $this->postJson($path,['actual_return_branch_id'=>$branch->public_id,'odometer'=>1100,'fuel_percent'=>50,'damage_reported'=>false,'safe_to_rent'=>true,'notes'=>'Keys returned'],$h)->assertOk()->assertJsonPath('meta.upcoming_rentals_to_review',1);
  $this->assertSame('Abu Dhabi',$v->fresh()->branch);$this->assertSame(1100,$v->fresh()->odometer);
  $this->assertSame('completed',$rental->fresh()->status);$nextRental=CarRental::where('id','!=',$rental->id)->firstOrFail();$this->assertSame('requested',$nextRental->status);$this->assertTrue($nextRental->location_review_required);
  $this->patchJson('/api/v1/rental/admin/rentals/'.$nextRental->public_id,['status'=>'confirmed'],$h)->assertUnprocessable()->assertJsonPath('message','Review and resolve the vehicle location before proceeding.');
  $this->postJson('/api/v1/rental/admin/rentals/'.$nextRental->public_id.'/location-review',['notes'=>'Transfer arranged to Dubai'],$h)->assertOk();
  $this->assertFalse($nextRental->fresh()->location_review_required);
  $this->assertDatabaseHas('audit_logs',['action'=>'rental.location_review.resolved','resource_id'=>$nextRental->public_id]);
  $this->assertDatabaseHas('audit_logs',['action'=>'rental.return.recorded','resource_id'=>$rental->public_id]);
  $this->postJson($path,['actual_return_branch_id'=>$branch->public_id,'odometer'=>1100,'fuel_percent'=>50,'damage_reported'=>false,'safe_to_rent'=>true],$h)->assertUnprocessable();
 }

 public function test_return_inspection_takes_unsafe_vehicle_out_of_service_and_flags_affected_bookings():void {
  $v=$this->fleet();$h=$this->adminHeaders();$data=$this->requestData($v);
  $this->postJson('/api/v1/rental/requests',$data)->assertCreated();$rental=CarRental::firstOrFail();$rental->update(['status'=>'active']);
  $next=[...$data,'pickup_date'=>$data['return_date'],'return_date'=>now()->addDays(7)->toDateString()];$this->postJson('/api/v1/rental/requests',$next)->assertCreated();
  $branch=\App\Models\RentalLocation::where('name','Dubai')->firstOrFail();$path='/api/v1/rental/admin/rentals/'.$rental->public_id.'/return';
  $inspection=['actual_return_branch_id'=>$branch->public_id,'odometer'=>100,'fuel_percent'=>35,'damage_reported'=>true,'safe_to_rent'=>false];
  $this->postJson($path,$inspection,$h)->assertUnprocessable();
  $this->assertSame('active',$rental->fresh()->status);$this->assertSame('available',$v->fresh()->status);
  $this->postJson($path,[...$inspection,'damage_details'=>'Front bumper damage'],$h)->assertOk()->assertJsonPath('meta.unavailable_vehicle_bookings',1);
  $this->assertSame('maintenance',$v->fresh()->status);$this->assertSame('Front bumper damage',$rental->fresh()->return_inspection['damage_details']);
  $this->assertFalse($rental->fresh()->return_inspection['safe_to_rent']);
  $case=\App\Models\RentalDamageCase::where('car_rental_id',$rental->id)->firstOrFail();$this->assertSame('open',$case->status);$this->assertSame('Front bumper damage',$case->description);
  $nextRental=CarRental::where('id','!=',$rental->id)->firstOrFail();
  $this->patchJson('/api/v1/rental/admin/rentals/'.$nextRental->public_id,['status'=>'confirmed'],$h)->assertUnprocessable()->assertJsonPath('message','Vehicle is not in service.');
  $this->getJson('/api/v1/rental/vehicles')->assertOk()->assertJsonCount(0,'data');
 }

 public function test_damage_case_can_be_reviewed_and_resolved_without_returning_vehicle_to_service():void {
  $v=$this->fleet();$h=$this->adminHeaders();$this->postJson('/api/v1/rental/requests',$this->requestData($v))->assertCreated();$rental=CarRental::firstOrFail();$rental->update(['status'=>'active']);
  $branch=\App\Models\RentalLocation::where('name','Dubai')->firstOrFail();
  $this->postJson('/api/v1/rental/admin/rentals/'.$rental->public_id.'/return',['actual_return_branch_id'=>$branch->public_id,'odometer'=>100,'fuel_percent'=>25,'damage_reported'=>true,'damage_details'=>'Scratch on door','safe_to_rent'=>false],$h)->assertOk();
  $case=\App\Models\RentalDamageCase::firstOrFail();$path='/api/v1/rental/admin/damage-cases/'.$case->public_id;
  $this->getJson('/api/v1/rental/admin/damage-cases',$h)->assertOk()->assertJsonPath('data.0.rental.reference',$rental->reference)->assertJsonPath('data.0.vehicle.name',$v->name);
  $this->patchJson($path,['status'=>'resolved'],$h)->assertUnprocessable();
  $this->patchJson($path,['status'=>'in_review'],$h)->assertOk();
  $this->patchJson($path,['status'=>'resolved','resolution'=>'Damage reviewed with service team'],$h)->assertOk();
  $this->assertSame('maintenance',$v->fresh()->status);$this->assertDatabaseHas('audit_logs',['action'=>'rental.damage_case.updated','resource_id'=>$case->public_id]);
  $this->patchJson($path,['status'=>'in_review'],$h)->assertOk();$this->assertNull($case->fresh()->resolution);
 }

 public function test_inspection_photos_are_private_scoped_and_only_allowed_after_return():void {
  \Illuminate\Support\Facades\Storage::fake('rental_inspections');$v=$this->fleet();$h=$this->adminHeaders();$data=$this->requestData($v);
  $this->postJson('/api/v1/rental/requests',$data)->assertCreated();$rental=CarRental::firstOrFail();
  $path='/api/v1/rental/admin/rentals/'.$rental->public_id.'/return-photos';
  $temp=tempnam(sys_get_temp_dir(),'maestro-inspection-');file_put_contents($temp,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/aWQAAAAASUVORK5CYII='));
  try {
   $file=fn()=>new \Illuminate\Http\UploadedFile($temp,'inspection.png','image/png',null,true);
   $this->postJson($path,['photo'=>$file()])->assertUnauthorized();
   $this->postJson($path,['photo'=>$file()],$h)->assertUnprocessable();
   $rental->update(['status'=>'completed','returned_at'=>now()]);
   $photo=$this->postJson($path,['photo'=>$file()],$h)->assertCreated()->json('data.public_id');
   $this->app['auth']->forgetGuards();$this->getJson($path)->assertUnauthorized();$this->getJson($path,$h)->assertOk()->assertJsonCount(1,'data')->assertJsonMissingPath('data.0.path');
   $this->get($path.'/'.$photo,$h)->assertOk()->assertHeader('Cache-Control','no-store, private');
   $next=[...$data,'pickup_date'=>$data['return_date'],'return_date'=>now()->addDays(7)->toDateString()];$this->postJson('/api/v1/rental/requests',$next)->assertCreated();$other=CarRental::where('id','!=',$rental->id)->firstOrFail();
   $this->get('/api/v1/rental/admin/rentals/'.$other->public_id.'/return-photos/'.$photo,$h)->assertNotFound();
   $this->assertDatabaseHas('audit_logs',['action'=>'rental.return_photo.uploaded','resource_id'=>$rental->public_id]);
   $this->assertCount(1,\Illuminate\Support\Facades\Storage::disk('rental_inspections')->allFiles());
  } finally {@unlink($temp);}
 }

}
