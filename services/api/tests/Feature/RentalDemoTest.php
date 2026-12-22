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
 public function test_public_offers_show_actual_weekly_and_monthly_savings_for_available_dates():void {
  $v=$this->fleet();$date=now('Asia/Dubai')->addDays(2)->toDateString();$response=$this->getJson('/api/v1/rental/offers?pickup_date='.$date)->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.name','Nissan Patrol')->assertJsonPath('data.0.options.0.days',7)->assertJsonPath('data.0.options.0.total_amount',630)->assertJsonPath('data.0.options.0.saving',105)->assertJsonPath('data.0.options.1.days',30)->assertJsonPath('data.0.options.1.total_amount',2100)->assertJsonMissingPath('data.0.plate');$this->assertSame($date,$response->json('meta.pickup_date'));
  $this->postJson('/api/v1/rental/requests',[...$this->requestData($v),'pickup_date'=>$date,'return_date'=>\Carbon\Carbon::parse($date)->addDays(8)->toDateString()])->assertCreated();$this->getJson('/api/v1/rental/offers?pickup_date='.$date)->assertOk()->assertJsonCount(0,'data');
 }
 public function test_end_to_end_hold_pricing_staff_confirmation_and_localized_confirmation_email():void {
  \Illuminate\Support\Facades\Queue::fake();$v=$this->fleet();$d=$this->requestData($v);$admin=$this->adminHeaders();$this->putJson('/api/v1/rental/admin/hold-settings',['minutes'=>45],$admin)->assertOk();$settings=['channels'=>['email'=>true],'types'=>['booking_confirmed'=>true],'templates'=>[['type'=>'booking_confirmed','channel'=>'email','locale'=>'ar','subject'=>'Confirmation {{reference}}','body'=>'Arabic {{name}} {{vehicle}} {{pickup_location}} {{return_location}}']]];\App\Models\PlatformSetting::updateOrCreate(['group'=>'maestro_notifications','key'=>'configuration'],['value'=>$settings]);\App\Models\MaestroNotificationProvider::create(['channel'=>'email','driver'=>'smtp','settings'=>['host'=>'smtp.example.test','port'=>587,'encryption'=>'tls','from_address'=>'sender@example.test','from_name'=>'Maestro'],'secret'=>'test-password']);
  $account=\App\Models\MaestroCustomerAccount::create(['name'=>'Customer','channel'=>'email','identifier'=>'customer@example.test','preferred_locale'=>'ar','testing'=>false]);$customer=['Authorization'=>'Bearer '.$account->createToken('account',['maestro:customer'])->plainTextToken];$this->app['auth']->forgetGuards();$params=['ids'=>$v->public_id,'pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date'],'pickup_location'=>$d['pickup_location']];$quote=$this->getJson('/api/v1/rental/vehicles?'.http_build_query($params))->assertOk()->assertJsonPath('data.0.quote.total_amount',315);$created=$this->postJson('/api/v1/maestro-customer-auth/bookings',[...$d,'quote_fingerprint'=>$quote->json('data.0.quote.fingerprint')],$customer)->assertCreated();$booking=CarRental::where('public_id',$created->json('data.id'))->firstOrFail();$this->assertEqualsWithDelta(45,now()->diffInMinutes($booking->hold_expires_at),0.1);$this->getJson('/api/v1/rental/vehicles?'.http_build_query($params))->assertJsonCount(0,'data');
  $this->app['auth']->forgetGuards();$dashboard=$this->getJson('/api/v1/rental/admin/dashboard',$admin)->assertOk();$this->assertTrue(collect($dashboard->json('data.rentals'))->contains('reference',$booking->reference));$this->patchJson('/api/v1/rental/admin/rentals/'.$booking->public_id,['status'=>'confirmed'],$admin)->assertOk();$delivery=\Illuminate\Support\Facades\DB::table('maestro_booking_email_deliveries')->where('car_rental_id',$booking->id)->first();$this->assertSame('booking_confirmed',$delivery->event);$this->assertSame('customer@example.test',$delivery->recipient);$body=null;$mailer=\Mockery::mock(\Illuminate\Mail\Mailer::class);$mailer->shouldReceive('send')->once()->andReturnUsing(function($views,$data,$callback)use(&$body){$body=$data['body'];});\Illuminate\Support\Facades\Mail::shouldReceive('build')->once()->andReturn($mailer);(new \App\Jobs\SendMaestroBookingEmail($delivery->public_id))->handle(app(\App\Services\MaestroNotificationService::class));$this->assertStringStartsWith('Arabic Demo Customer Nissan Patrol Dubai branch',$body);$this->assertDatabaseHas('maestro_booking_email_deliveries',['id'=>$delivery->id,'status'=>'sent']);$this->app['auth']->forgetGuards();$this->getJson('/api/v1/maestro-customer-auth/bookings',$customer)->assertOk()->assertJsonPath('data.0.status','confirmed');$this->travel(46)->minutes();app(\App\Services\RentalHoldService::class)->expireDue();$this->assertSame('confirmed',$booking->fresh()->status);
 }
 public function test_manual_payment_requests_support_multiple_purposes_and_are_audited():void {
  $v=$this->fleet();$booking=$this->postJson('/api/v1/rental/requests',$this->requestData($v))->assertCreated()->json('data.id');$base='/api/v1/rental/admin/rentals/'.$booking.'/payment-requests';$this->getJson($base)->assertUnauthorized();$h=$this->adminHeaders();$this->postJson($base,['purpose'=>'rental','method'=>'cash','amount'=>'100.00'],$h)->assertUnprocessable();
  $settings=['cash'=>['enabled'=>true,'instructions'=>'Pay at branch'],'bank_transfer'=>['enabled'=>true,'instructions'=>'Bank details supplied by team']];$this->putJson('/api/v1/rental/admin/payment-methods',$settings,$h)->assertOk();$rent=$this->postJson($base,['purpose'=>'rental','method'=>'cash','amount'=>'100.00'],$h)->assertCreated()->json('data.public_id');$deposit=$this->postJson($base,['purpose'=>'deposit','method'=>'bank_transfer','amount'=>'500.00'],$h)->assertCreated()->json('data.public_id');$this->getJson($base,$h)->assertOk()->assertJsonCount(2,'data')->assertJsonPath('meta.card_hold_available',false);$this->postJson($base,['purpose'=>'deposit','method'=>'card_hold','amount'=>'500.00'],$h)->assertUnprocessable();$this->patchJson($base.'/'.$rent,['status'=>'recorded','note'=>'Cash verified at branch'],$h)->assertOk();$this->patchJson($base.'/'.$rent,['status'=>'recorded','note'=>'Duplicate'],$h)->assertUnprocessable();$this->patchJson($base.'/'.$deposit,['status'=>'cancelled','note'=>'Customer chose another method'],$h)->assertOk();$this->assertDatabaseHas('audit_logs',['action'=>'rental.payment_request.recorded','resource_id'=>$rent]);$this->assertDatabaseHas('audit_logs',['action'=>'rental.payment_request.cancelled','resource_id'=>$deposit]);$this->assertSame('unpaid',CarRental::where('public_id',$booking)->firstOrFail()->payment_status);
 }
 public function test_payment_email_requires_enabled_delivery_and_logs_status_without_external_send():void {
  \Illuminate\Support\Facades\Queue::fake();$v=$this->fleet();$booking=$this->postJson('/api/v1/rental/requests',[...$this->requestData($v),'email'=>'guest@example.test','locale'=>'ar'])->assertCreated()->json('data.id');$h=$this->adminHeaders();$this->putJson('/api/v1/rental/admin/payment-methods',['cash'=>['enabled'=>true,'instructions'=>'Pay at branch'],'bank_transfer'=>['enabled'=>false,'instructions'=>'']],$h)->assertOk();$base='/api/v1/rental/admin/rentals/'.$booking.'/payment-requests';$id=$this->postJson($base,['purpose'=>'rental','method'=>'cash','amount'=>'100.00'],$h)->assertCreated()->json('data.public_id');$url=$base.'/'.$id.'/email';$this->postJson($url,[],$h)->assertUnprocessable();$this->assertDatabaseCount('rental_payment_messages',0);\App\Models\PlatformSetting::updateOrCreate(['group'=>'maestro_notifications','key'=>'configuration'],['value'=>['channels'=>['email'=>true],'types'=>['payment_update'=>true]]]);\App\Models\MaestroNotificationProvider::create(['channel'=>'email','driver'=>'smtp','settings'=>['host'=>'smtp.example.test','port'=>587,'encryption'=>'tls','from_address'=>'sender@example.test','from_name'=>'Maestro'],'secret'=>'test-password']);$this->postJson($url,[],$h)->assertStatus(202);$this->postJson($url,[],$h)->assertUnprocessable();$message=\Illuminate\Support\Facades\DB::table('rental_payment_messages')->first();$this->assertSame('ar',$message->locale);$this->assertSame('queued',$message->status);$this->assertDatabaseHas('audit_logs',['action'=>'rental.payment_message.queued','resource_id'=>$id]);$this->getJson($base,$h)->assertOk()->assertJsonPath('messages.0.recipient','guest@example.test');$this->patchJson($base.'/'.$id,['status'=>'cancelled','note'=>'Cancelled by customer'],$h)->assertOk();(new \App\Jobs\SendRentalPaymentEmail($message->public_id))->handle(app(\App\Services\MaestroNotificationService::class));$this->assertDatabaseHas('rental_payment_messages',['public_id'=>$message->public_id,'status'=>'failed']);
 }
 public function test_account_bookings_are_created_and_visible_only_to_the_authenticated_account():void {
  $v=$this->fleet();$data=$this->requestData($v);$a=\App\Models\MaestroCustomerAccount::create(['name'=>'A','channel'=>'email','identifier'=>'a@example.test','testing'=>false]);$b=\App\Models\MaestroCustomerAccount::create(['name'=>'B','channel'=>'email','identifier'=>'b@example.test','testing'=>false]);$ha=['Authorization'=>'Bearer '.$a->createToken('account',['maestro:customer'])->plainTextToken];$hb=['Authorization'=>'Bearer '.$b->createToken('account',['maestro:customer'])->plainTextToken];$path='/api/v1/maestro-customer-auth/bookings';
  $this->get($path)->assertUnauthorized();$this->postJson($path,$data)->assertUnauthorized();$this->postJson($path,[...$data,'maestro_customer_account_id'=>$b->id],$ha)->assertCreated();$this->assertDatabaseHas('car_rentals',['maestro_customer_account_id'=>$a->id]);$this->getJson($path,$ha)->assertOk()->assertJsonCount(1,'data')->assertJsonMissingPath('data.0.vehicle.plate')->assertJsonMissingPath('data.0.customer');$this->app['auth']->forgetGuards();$this->getJson($path,$hb)->assertOk()->assertJsonCount(0,'data');
  $this->app['auth']->forgetGuards();$this->postJson('/api/v1/rental/requests',[...$data,'pickup_date'=>$data['return_date'],'return_date'=>now()->addDays(7)->toDateString(),'maestro_customer_account_id'=>$b->id])->assertCreated();$this->assertDatabaseHas('car_rentals',['pickup_date'=>$data['return_date'],'maestro_customer_account_id'=>null]);
 }
 public function test_combined_season_promotion_coupon_branch_fee_and_confirmation_flow():void {
  $v=$this->fleet();$d=$this->requestData($v);$admin=$this->adminHeaders();$origin=\App\Models\RentalLocation::where('name','Dubai')->firstOrFail();$destination=\App\Models\RentalLocation::where('name','Abu Dhabi')->firstOrFail();
  $this->postJson('/api/v1/rental/admin/vehicles/'.$v->public_id.'/season-rates',['name'=>'Peak','start_date'=>$d['pickup_date'],'end_date'=>$d['return_date'],'daily_rate'=>200],$admin)->assertCreated();$promo=['name'=>'SUV offer','scope'=>'category','scope_value'=>'SUV','start_date'=>$d['pickup_date'],'end_date'=>$d['return_date'],'minimum_days'=>2,'percentage'=>5,'priority'=>0];$pid=$this->postJson('/api/v1/rental/admin/promotions',$promo,$admin)->assertCreated()->json('data.public_id');$this->patchJson('/api/v1/rental/admin/promotions/'.$pid,['active'=>true],$admin)->assertOk();
  $this->postJson('/api/v1/rental/admin/location-fees',['origin_id'=>$origin->public_id,'destination_id'=>$destination->public_id,'amount'=>50],$admin)->assertCreated();$today=now('Asia/Dubai')->toDateString();$coupon=$this->postJson('/api/v1/rental/admin/coupons',['code'=>'TEN','name'=>'Ten percent','percentage'=>10,'start_date'=>$today,'end_date'=>$today,'max_uses'=>1],$admin)->assertCreated()->json('data.public_id');$this->patchJson('/api/v1/rental/admin/coupons/'.$coupon,['active'=>true],$admin)->assertOk();
  $query=['ids'=>$v->public_id,'pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date'],'pickup_location'=>$d['pickup_location'],'return_branch_id'=>$destination->public_id];$this->getJson('/api/v1/rental/vehicles?'.http_build_query($query))->assertOk()->assertJsonPath('data.0.quote.subtotal',600)->assertJsonPath('data.0.quote.discount_amount',30)->assertJsonPath('data.0.quote.location_fee.amount',50)->assertJsonPath('data.0.quote.total_amount',651);
  $quote=$this->getJson('/api/v1/rental/vehicles?'.http_build_query([...$query,'coupon_code'=>'TEN']))->assertOk()->assertJsonPath('data.0.quote.discount_amount',60)->assertJsonPath('data.0.quote.total_amount',619.5);$account=\App\Models\MaestroCustomerAccount::create(['name'=>'Customer','channel'=>'email','identifier'=>'verified@example.test','testing'=>false]);$h=['Authorization'=>'Bearer '.$account->createToken('account',['maestro:customer'])->plainTextToken];$this->app['auth']->forgetGuards();$response=$this->postJson('/api/v1/maestro-customer-auth/bookings',[...$d,'return_branch_id'=>$destination->public_id,'coupon_code'=>'TEN','quote_fingerprint'=>$quote->json('data.0.quote.fingerprint')],$h)->assertCreated()->assertJsonPath('data.total_amount',619.5);$r=CarRental::where('public_id',$response->json('data.id'))->firstOrFail();$this->assertSame('Abu Dhabi branch',$r->return_location);$this->assertSame('Dubai branch',$r->pickup_location);$this->assertDatabaseHas('rental_coupons',['code'=>'TEN','used_count'=>1]);$this->assertSame('TEN',$r->price_snapshot['coupon']['code']);
  $r->customer->update(['verification_status'=>'verified','license_number'=>'LICENSE','license_expires_at'=>now()->addYear()]);$this->app['auth']->forgetGuards();$this->patchJson('/api/v1/rental/admin/rentals/'.$r->public_id,['status'=>'confirmed'],$admin)->assertOk();$this->app['auth']->forgetGuards();$this->getJson('/api/v1/maestro-customer-auth/bookings',$h)->assertOk()->assertJsonPath('data.0.status','confirmed');$this->getJson('/api/v1/maestro-customer-auth/notifications',$h)->assertOk()->assertJsonPath('data.0.type','booking')->assertJsonPath('data.0.status','confirmed')->assertJsonPath('data.1.status','requested');
 }
 public function test_testing_account_bookings_are_isolated_from_real_customer_records():void {
  \App\Models\PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>true]]);$a=\App\Models\MaestroCustomerAccount::create(['name'=>'Test','channel'=>'email','identifier'=>'test@example.test','testing'=>true]);$h=['Authorization'=>'Bearer '.$a->createToken('account',['maestro:customer'])->plainTextToken];$v=$this->fleet();$real=RentalCustomer::create(['phone'=>'971500000900','name'=>'Real customer','type'=>'resident','verification_status'=>'verified','license_number'=>'REAL','license_expires_at'=>now()->addYear()]);$this->postJson('/api/v1/maestro-customer-auth/bookings',$this->requestData($v),$h)->assertCreated();$r=CarRental::firstOrFail();$this->assertNotSame($real->id,$r->rental_customer_id);$this->assertTrue((bool)$r->customer->testing);$this->assertSame($a->id,$r->customer->testing_account_id);$this->getJson('/api/v1/maestro-customer-auth/bookings',$h)->assertOk()->assertJsonCount(1,'data');
  config(['services.support.integration_token'=>'test-secret']);$this->app['auth']->forgetGuards();$this->getJson('/api/v1/rental/support/customer?phone=971500000900',['X-Support-Integration-Token'=>'test-secret'])->assertOk()->assertJsonPath('data.name','Real customer')->assertJsonCount(0,'data.rentals');$next=[...$this->requestData($v),'pickup_date'=>now()->addDays(6)->toDateString(),'return_date'=>now()->addDays(7)->toDateString()];$public=$this->postJson('/api/v1/rental/requests',$next)->assertCreated();$this->assertSame($real->id,CarRental::where('public_id',$public->json('data.id'))->firstOrFail()->rental_customer_id);
 }
 public function test_booking_email_is_queued_only_when_enabled_and_renders_in_customer_language():void {
  \Illuminate\Support\Facades\Queue::fake();$v=$this->fleet();$d=[...$this->requestData($v),'email'=>'guest@example.test','locale'=>'ar'];\App\Models\PlatformSetting::updateOrCreate(['group'=>'maestro_notifications','key'=>'configuration'],['value'=>['channels'=>['email'=>true],'types'=>['booking_requested'=>true],'templates'=>[['type'=>'booking_requested','channel'=>'email','locale'=>'ar','subject'=>'Request {{reference}}','body'=>'Arabic {{name}} {{vehicle}}']]]]);\App\Models\MaestroNotificationProvider::create(['channel'=>'email','driver'=>'smtp','settings'=>['host'=>'smtp.example.test','port'=>587,'encryption'=>'tls','from_address'=>'sender@example.test','from_name'=>'Maestro'],'secret'=>'test-password']);
  $this->postJson('/api/v1/rental/requests',$d)->assertCreated();$delivery=\Illuminate\Support\Facades\DB::table('maestro_booking_email_deliveries')->first();$this->assertSame('queued',$delivery->status);$this->assertSame('guest@example.test',$delivery->recipient);$body=null;$mailer=\Mockery::mock(\Illuminate\Mail\Mailer::class);$mailer->shouldReceive('send')->once()->andReturnUsing(function($views,$data,$callback)use(&$body){$body=$data['body'];});\Illuminate\Support\Facades\Mail::shouldReceive('build')->once()->andReturn($mailer);$job=new \App\Jobs\SendMaestroBookingEmail($delivery->public_id);$job->handle(app(\App\Services\MaestroNotificationService::class));$job->handle(app(\App\Services\MaestroNotificationService::class));$this->assertStringStartsWith('Arabic Demo Customer Nissan Patrol',$body);$this->assertDatabaseHas('maestro_booking_email_deliveries',['public_id'=>$delivery->public_id,'status'=>'sent']);
 }
 public function test_outdated_confirmation_email_is_not_sent_after_cancellation():void {
  \Illuminate\Support\Facades\Queue::fake();$v=$this->fleet();\App\Models\PlatformSetting::updateOrCreate(['group'=>'maestro_notifications','key'=>'configuration'],['value'=>['channels'=>['email'=>true],'types'=>['booking_confirmed'=>true]]]);$booking=$this->postJson('/api/v1/rental/requests',[...$this->requestData($v),'email'=>'guest@example.test'])->assertCreated()->json('data.id');$h=$this->adminHeaders();$this->patchJson('/api/v1/rental/admin/rentals/'.$booking,['status'=>'confirmed'],$h)->assertOk();$delivery=\Illuminate\Support\Facades\DB::table('maestro_booking_email_deliveries')->first();$this->patchJson('/api/v1/rental/admin/rentals/'.$booking,['status'=>'cancelled'],$h)->assertOk();\Illuminate\Support\Facades\Mail::shouldReceive('build')->never();(new \App\Jobs\SendMaestroBookingEmail($delivery->public_id))->handle(app(\App\Services\MaestroNotificationService::class));$this->assertDatabaseHas('maestro_booking_email_deliveries',['public_id'=>$delivery->public_id,'status'=>'superseded']);
 }
 public function test_agent_can_queue_confirmation_once_after_booking_is_confirmed():void {
  \Illuminate\Support\Facades\Queue::fake();$v=$this->fleet();$booking=$this->postJson('/api/v1/rental/requests',[...$this->requestData($v),'email'=>'guest@example.test'])->assertCreated()->json('data.id');$h=$this->adminHeaders();$url='/api/v1/rental/admin/rentals/'.$booking.'/confirmation-email';$this->postJson($url,[])->assertUnauthorized();$this->postJson($url,[],$h)->assertUnprocessable();$this->patchJson('/api/v1/rental/admin/rentals/'.$booking,['status'=>'confirmed'],$h)->assertOk();$this->postJson($url,[],$h)->assertUnprocessable();\App\Models\PlatformSetting::updateOrCreate(['group'=>'maestro_notifications','key'=>'configuration'],['value'=>['channels'=>['email'=>true],'types'=>['booking_confirmed'=>true]]]);$this->postJson($url,[],$h)->assertStatus(202);$this->postJson($url,[],$h)->assertUnprocessable();$this->assertDatabaseCount('maestro_booking_email_deliveries',1);$this->assertDatabaseHas('audit_logs',['action'=>'rental.confirmation_email.queued','resource_id'=>$booking]);
 }
 public function test_testing_account_never_queues_booking_email():void {
  \Illuminate\Support\Facades\Queue::fake();\App\Models\PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>true]]);\App\Models\PlatformSetting::updateOrCreate(['group'=>'maestro_notifications','key'=>'configuration'],['value'=>['channels'=>['email'=>true],'types'=>['booking_requested'=>true]]]);$a=\App\Models\MaestroCustomerAccount::create(['name'=>'Test','channel'=>'email','identifier'=>'test@example.test','testing'=>true]);$h=['Authorization'=>'Bearer '.$a->createToken('account',['maestro:customer'])->plainTextToken];$this->postJson('/api/v1/maestro-customer-auth/bookings',[...$this->requestData($this->fleet()),'email'=>'real@example.test'],$h)->assertCreated();$this->assertDatabaseCount('maestro_booking_email_deliveries',0);
 }
 public function test_admin_sees_account_documents_and_can_confirm_before_handover_verification():void {
  $v=$this->fleet();$account=\App\Models\MaestroCustomerAccount::create(['name'=>'Customer','channel'=>'email','identifier'=>'person@example.test','testing'=>false]);$customer=['Authorization'=>'Bearer '.$account->createToken('account',['maestro:customer'])->plainTextToken];$created=$this->postJson('/api/v1/maestro-customer-auth/bookings',$this->requestData($v),$customer)->assertCreated();$id=$created->json('data.id');
  \Illuminate\Support\Facades\DB::table('maestro_account_documents')->insert(['public_id'=>(string)\Illuminate\Support\Str::ulid(),'maestro_customer_account_id'=>$account->id,'type'=>'driving_licence','path'=>'private/test.pdf','mime'=>'application/pdf','size'=>100,'review_status'=>'pending','created_at'=>now(),'updated_at'=>now()]);
  $this->app['auth']->forgetGuards();$admin=$this->adminHeaders();$this->getJson('/api/v1/rental/admin/dashboard',$admin)->assertOk()->assertJsonPath('data.rentals.0.website_account_id',$account->public_id)->assertJsonPath('data.rentals.0.account_document_status.driving_licence','pending')->assertJsonPath('data.rentals.0.account_document_status.identity','missing')->assertJsonMissingPath('data.rentals.0.account')->assertJsonMissingPath('data.rentals.0.account_document_status.path');$this->patchJson('/api/v1/rental/admin/rentals/'.$id,['status'=>'confirmed'],$admin)->assertOk()->assertJsonPath('data.status','confirmed');$this->patchJson('/api/v1/rental/admin/rentals/'.$id,['status'=>'active'],$admin)->assertUnprocessable()->assertJsonPath('message','Verify the customer and a driving license valid through the return date before vehicle handover.');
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
 public function test_seed_is_repeatable_and_does_not_recreate_customers_or_rentals():void {
  $this->seed(MaestroDemoSeeder::class);$this->seed(MaestroDemoSeeder::class);$this->assertDatabaseCount('rental_vehicles',10);$this->assertDatabaseCount('rental_customers',0);$this->assertDatabaseCount('car_rentals',0);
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
  $data=['reference'=>$v->reference,'name'=>$v->name,'brand'=>$v->brand,'year'=>$v->year,'category'=>$v->category,'branch'=>$v->branch,'plate'=>$v->plate,'color'=>$v->color,'seats'=>$v->seats,'daily_rate'=>100,'weekly_rate'=>600,'monthly_rate'=>2000,'deposit'=>1000,'image_url'=>'/assets/maestro/patrol.jpg','listing_image_url'=>'https://example.com/side.jpg','description_ar'=>'سيارة مريحة','features_ar'=>['ناقل حركة أوتوماتيكي'],'image_gallery'=>['https://example.com/side.jpg','https://example.com/rear.jpg'],'video_url'=>'https://example.com/car.mp4','status'=>'available'];
  $this->putJson('/api/v1/rental/admin/vehicles/'.$v->public_id,$data,$headers)->assertOk();
  $this->getJson('/api/v1/rental/vehicles')->assertOk()->assertJsonPath('data.0.description_ar','سيارة مريحة')->assertJsonPath('data.0.features_ar.0','ناقل حركة أوتوماتيكي')->assertJsonPath('data.0.listing_image_url','https://example.com/side.jpg')->assertJsonPath('data.0.image_gallery.1','https://example.com/rear.jpg')->assertJsonPath('data.0.video_url','https://example.com/car.mp4')->assertJsonMissingPath('data.0.plate');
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
  $this->patchJson('/api/v1/rental/admin/rentals/'.$b->public_id,['status'=>'confirmed'],$h)->assertOk();
  $this->patchJson('/api/v1/rental/admin/rentals/'.$b->public_id,['status'=>'active'],$h)->assertUnprocessable();
  $this->putJson('/api/v1/rental/admin/customers/'.$b->customer->public_id,['name'=>'Demo Customer','phone'=>'+971500000900','type'=>'resident','verification_status'=>'verified','license_number'=>'DEMO-LICENSE','license_expires_at'=>now()->addYear()->toDateString()],$h)->assertOk()->assertJsonPath('data.phone','971500000900');
  $this->patchJson('/api/v1/rental/admin/rentals/'.$b->public_id,['status'=>'active'],$h)->assertOk()->assertJsonPath('data.status','active');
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
 public function test_account_enquiries_are_private_and_guest_submissions_are_not_claimed():void {
  $user=User::factory()->create();$form=\App\Models\MarketingForm::create(['slug'=>'rental-enquiry','name'=>'Rental requests','status'=>'published','current_version'=>1,'created_by'=>$user->id]);$form->versions()->create(['version'=>1,'fields'=>[],'consent_text'=>'I agree','success_message'=>'Thanks','created_by'=>$user->id]);
  \App\Models\PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>true]]);$a=\App\Models\MaestroCustomerAccount::create(['name'=>'A','channel'=>'email','identifier'=>'a@example.test','testing'=>true]);$b=\App\Models\MaestroCustomerAccount::create(['name'=>'B','channel'=>'email','identifier'=>'b@example.test','testing'=>true]);$ha=['Authorization'=>'Bearer '.$a->createToken('account',['maestro:customer'])->plainTextToken];$hb=['Authorization'=>'Bearer '.$b->createToken('account',['maestro:customer'])->plainTextToken];$data=['name'=>'A','phone'=>'971500001234','message'=>'Please contact me','consent'=>true,'data'=>['subject'=>'business'],'maestro_customer_account_id'=>$b->id];$path='/api/v1/maestro-customer-auth/enquiries';
  $this->getJson($path)->assertUnauthorized();$this->postJson($path,$data,$ha)->assertCreated();$this->assertDatabaseHas('crm_leads',['maestro_customer_account_id'=>$a->id]);$this->getJson($path,$ha)->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.subject','business')->assertJsonPath('data.0.status','received')->assertJsonMissingPath('data.0.phone')->assertHeader('Cache-Control','no-store, private');$this->app['auth']->forgetGuards();$this->getJson($path,$hb)->assertOk()->assertJsonCount(0,'data');
  $this->app['auth']->forgetGuards();$this->postJson('/api/v1/forms/rental-enquiry/submissions',$data)->assertCreated();$this->assertDatabaseHas('crm_leads',['maestro_customer_account_id'=>null]);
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

 public function test_delivery_fees_are_configurable_waived_and_snapshotted():void {
  $vehicle=$this->fleet();$headers=$this->adminHeaders();$branch=\App\Models\RentalLocation::where('name','Dubai')->firstOrFail();
  $this->putJson('/api/v1/rental/admin/delivery-fees',['rules'=>[['branch_id'=>$branch->public_id,'hotel'=>['amount'=>100,'waive_minimum_days'=>30],'airport'=>['amount'=>150]]]],$headers)->assertOk();
  $start=now()->addDays(3)->toDateString();$base=['ids'=>$vehicle->public_id,'pickup_date'=>$start,'return_date'=>now()->addDays(6)->toDateString(),'pickup_location'=>'Hotel delivery (confirm with team)'];
  $this->getJson('/api/v1/rental/vehicles?'.http_build_query($base))->assertOk()->assertJsonPath('data.0.quote.pickup_fee.status','configured')->assertJsonPath('data.0.quote.pickup_fee.amount',100)->assertJsonPath('data.0.quote.total_amount',420);
  $data=[...$this->requestData($vehicle),'pickup_location'=>$base['pickup_location'],'pickup_date'=>$start,'return_date'=>$base['return_date']];$this->postJson('/api/v1/rental/requests',$data)->assertCreated();$this->assertEquals(100,CarRental::firstOrFail()->price_snapshot['pickup_fee']['amount']);
  $long=[...$base,'pickup_date'=>now()->addDays(20)->toDateString(),'return_date'=>now()->addDays(50)->toDateString()];$this->getJson('/api/v1/rental/vehicles?'.http_build_query($long))->assertOk()->assertJsonPath('data.0.quote.pickup_fee.status','waived')->assertJsonPath('data.0.quote.pickup_fee.amount',0);
  $unknown=[...$long,'pickup_location'=>'Other custom address'];$this->getJson('/api/v1/rental/vehicles?'.http_build_query($unknown))->assertOk()->assertJsonPath('data.0.quote.pickup_fee.status','confirmation_required');
 }
 public function test_guest_booking_requires_captcha_when_enabled_and_can_remain_unpaid():void {
  $v=$this->fleet();$data=$this->requestData($v);config(['rental.turnstile.enabled'=>true,'rental.turnstile.site_key'=>'example-site','rental.turnstile.secret_key'=>'example-secret','rental.public_url'=>'https://maestroren.omniservex.com']);
  $this->postJson('/api/v1/rental/requests',$data)->assertUnprocessable()->assertJsonValidationErrors('human_token');$this->assertDatabaseCount('car_rentals',0);
  \Illuminate\Support\Facades\Http::fake(['challenges.cloudflare.com/*'=>\Illuminate\Support\Facades\Http::response(['success'=>true,'hostname'=>'maestroren.omniservex.com','action'=>'rental_booking'])]);
  $response=$this->postJson('/api/v1/rental/requests',[...$data,'human_token'=>'verified-token'])->assertCreated()->assertJsonPath('data.status','requested');
  $booking=CarRental::where('public_id',$response->json('data.id'))->firstOrFail();$this->assertSame('unpaid',$booking->payment_status);$this->assertNotNull($booking->hold_expires_at);
 }
 public function test_customer_account_booking_also_requires_captcha_when_enabled():void {
  $v=$this->fleet();$account=\App\Models\MaestroCustomerAccount::create(['name'=>'Customer','channel'=>'email','identifier'=>'captcha@example.test','testing'=>false]);$headers=['Authorization'=>'Bearer '.$account->createToken('account',['maestro:customer'])->plainTextToken];
  config(['rental.turnstile.enabled'=>true,'rental.turnstile.site_key'=>'example-site','rental.turnstile.secret_key'=>'example-secret','rental.public_url'=>'https://maestroren.omniservex.com']);
  $this->postJson('/api/v1/maestro-customer-auth/bookings',$this->requestData($v),$headers)->assertUnprocessable()->assertJsonValidationErrors('human_token');$this->assertDatabaseCount('car_rentals',0);
 }
 public function test_vat_setting_updates_new_quotes_and_offers_without_changing_existing_bookings():void {
  $v=$this->fleet();$d=$this->requestData($v);$h=$this->adminHeaders();$path='/api/v1/rental/admin/vat-settings';
  $this->getJson($path)->assertUnauthorized();$this->getJson($path,$h)->assertOk()->assertJsonPath('data.enabled',true)->assertJsonPath('data.rate',5);
  $original=$this->postJson('/api/v1/rental/requests',$d)->assertCreated();$booking=CarRental::where('public_id',$original->json('data.id'))->firstOrFail();$this->assertEquals(15,$booking->tax_amount);
  $this->putJson($path,['enabled'=>false],$h)->assertOk()->assertJsonPath('data.enabled',false);$this->assertDatabaseHas('audit_logs',['action'=>'rental.vat_settings.updated']);
  $dates=['ids'=>$v->public_id,'pickup_date'=>now()->addDays(10)->toDateString(),'return_date'=>now()->addDays(17)->toDateString(),'rate_period'=>'weekly'];$quote=$this->getJson('/api/v1/rental/vehicles?'.http_build_query($dates))->assertOk()->assertJsonPath('data.0.quote.vat_enabled',false)->assertJsonPath('data.0.quote.tax_amount',0)->assertJsonPath('data.0.quote.total_amount',600);
  $offers=$this->getJson('/api/v1/rental/offers?pickup_date='.$dates['pickup_date'])->assertOk();$this->assertEquals(100,$offers->json('data.0.options.0.saving'));$this->assertEquals(15,$booking->fresh()->tax_amount);
  $this->putJson($path,['enabled'=>true],$h)->assertOk();$this->postJson('/api/v1/rental/requests',[...$d,'pickup_date'=>$dates['pickup_date'],'return_date'=>$dates['return_date'],'rate_period'=>'weekly','quote_fingerprint'=>$quote->json('data.0.quote.fingerprint')])->assertUnprocessable()->assertJsonValidationErrors('quote_fingerprint');
 }
 public function test_minimum_rental_and_optional_extras_are_enforced_and_snapshotted():void {
  $v=$this->fleet();$v->update(['minimum_rental_days'=>3]);$h=$this->adminHeaders();$extras='/api/v1/rental/admin/extras';
  $this->getJson($extras)->assertUnauthorized();$saved=$this->putJson($extras,['items'=>[['name'=>'Child seat','name_ar'=>'مقعد طفل','amount'=>20,'billing'=>'day','active'=>true],['name'=>'Driver','amount'=>100,'billing'=>'rental','active'=>true],['name'=>'Hidden','amount'=>1,'billing'=>'rental','active'=>false]]],$h)->assertOk();$child=$saved->json('data.0.id');$driver=$saved->json('data.1.id');$hidden=$saved->json('data.2.id');$this->getJson('/api/v1/rental/extras')->assertOk()->assertJsonCount(2,'data');
  $d=$this->requestData($v);$short=[...$d,'return_date'=>now()->addDays(3)->toDateString()];$this->postJson('/api/v1/rental/requests',$short)->assertUnprocessable()->assertJsonValidationErrors('pickup_date');$this->assertDatabaseCount('car_rentals',0);
  $q=['ids'=>$v->public_id,'pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date'],'extras'=>$child.','.$driver];$quote=$this->getJson('/api/v1/rental/vehicles?'.http_build_query($q))->assertOk()->assertJsonPath('data.0.quote.extras_amount',160)->assertJsonPath('data.0.quote.tax_amount',23)->assertJsonPath('data.0.quote.total_amount',483);
  $this->postJson('/api/v1/rental/requests',[...$d,'extra_ids'=>[$child,$driver],'quote_fingerprint'=>$quote->json('data.0.quote.fingerprint')])->assertCreated()->assertJsonPath('data.total_amount',483);$booking=CarRental::firstOrFail();$this->assertCount(2,$booking->price_snapshot['extras']);$this->assertEquals(160,$booking->price_snapshot['extras_amount']);
  $next=[...$d,'pickup_date'=>now()->addDays(10)->toDateString(),'return_date'=>now()->addDays(13)->toDateString()];$this->postJson('/api/v1/rental/requests',[...$next,'extra_ids'=>[$hidden]])->assertUnprocessable()->assertJsonValidationErrors('extra_ids');
  $this->putJson($extras,['items'=>[]],$h)->assertOk();$this->assertEquals(160,$booking->fresh()->price_snapshot['extras_amount']);
 }
 public function test_public_availability_blocks_confirmed_bookings_and_unexpired_holds_but_releases_expired_holds():void {
  $v=$this->fleet();$d=$this->requestData($v);$q=http_build_query(['pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date']]);$url='/api/v1/rental/vehicles/'.$v->public_id.'/availability?'.$q;
  $this->getJson($url)->assertOk()->assertJsonPath('data.available',true)->assertJsonMissingPath('data.customer');
  $this->postJson('/api/v1/rental/requests',$d)->assertCreated();$booking=CarRental::firstOrFail();$this->getJson($url)->assertOk()->assertJsonPath('data.available',false)->assertJsonPath('data.reason','unavailable');
  $booking->update(['status'=>'confirmed']);$this->travel(2)->hours();$this->getJson($url)->assertJsonPath('data.available',false);$booking->update(['status'=>'requested','hold_expires_at'=>now()->subMinute()]);$this->getJson($url)->assertJsonPath('data.available',true);$this->assertSame('expired',$booking->fresh()->status);
  $v->update(['minimum_rental_days'=>4]);$this->getJson($url)->assertJsonPath('data.available',false)->assertJsonPath('data.reason','minimum_duration')->assertJsonPath('data.minimum_days',4);
 }
 public function test_overlapping_requests_require_consent_unless_automatic_is_enabled_and_never_reserve_the_car():void {
  \Illuminate\Support\Facades\Queue::fake();$v=$this->fleet();$d=$this->requestData($v);$admin=$this->adminHeaders();$user=User::firstOrFail();
  $form=\App\Models\MarketingForm::create(['slug'=>'rental-enquiry','name'=>'Rental requests','status'=>'published','current_version'=>1,'created_by'=>$user->id]);$form->versions()->create(['version'=>1,'fields'=>[],'consent_text'=>'I agree','success_message'=>'Thanks','created_by'=>$user->id]);
  $this->postJson('/api/v1/rental/requests',$d)->assertCreated();$booking=CarRental::firstOrFail();$q=http_build_query(['pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date'],'pickup_location'=>$d['pickup_location']]);$url='/api/v1/rental/vehicles/'.$v->public_id;
  $this->getJson($url.'/availability?'.$q)->assertOk()->assertJsonPath('data.available',false)->assertJsonPath('data.automatic_alternative',false);
  $quote=$this->getJson($url.'/alternative-quote?'.$q)->assertOk()->json('data.quote.fingerprint');$data=[...$d,'quote_fingerprint'=>$quote];
  $this->postJson('/api/v1/rental/alternative-requests',$data)->assertUnprocessable()->assertJsonValidationErrors('similar_consent');$result=$this->postJson('/api/v1/rental/alternative-requests',[...$data,'similar_consent'=>true])->assertCreated()->assertJsonPath('data.alternative_request',true);$lead=\App\Models\CrmLead::where('public_id',$result->json('data.reference'))->firstOrFail();$this->assertSame('alternative_vehicle',$lead->data['request_type']);$this->assertSame($v->public_id,$lead->data['vehicle_id']);$this->assertDatabaseCount('car_rentals',1);$this->assertSame('requested',$booking->fresh()->status);
  $this->app['auth']->forgetGuards();$this->putJson('/api/v1/rental/admin/unavailable-settings',['automatic'=>true],$admin)->assertOk()->assertJsonPath('data.automatic',true);$this->getJson($url.'/availability?'.$q)->assertJsonPath('data.automatic_alternative',true);$this->app['auth']->forgetGuards();$this->postJson('/api/v1/rental/alternative-requests',$data)->assertCreated();$this->assertDatabaseCount('car_rentals',1);$this->assertSame(2,\App\Models\CrmLead::where('data->request_type','alternative_vehicle')->count());
  $this->postJson('/api/v1/rental/requests',$d)->assertUnprocessable();$this->assertDatabaseCount('car_rentals',1);
 }

 public function test_alternative_request_is_linked_to_the_signed_in_customer():void {
  \Illuminate\Support\Facades\Queue::fake();$v=$this->fleet();$d=$this->requestData($v);$u=User::factory()->create();$form=\App\Models\MarketingForm::create(['slug'=>'rental-enquiry','name'=>'Rental requests','status'=>'published','current_version'=>1,'created_by'=>$u->id]);$form->versions()->create(['version'=>1,'fields'=>[],'consent_text'=>'I agree','success_message'=>'Thanks','created_by'=>$u->id]);$this->postJson('/api/v1/rental/requests',$d)->assertCreated();$q=http_build_query(['pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date'],'pickup_location'=>$d['pickup_location']]);$quote=$this->getJson('/api/v1/rental/vehicles/'.$v->public_id.'/alternative-quote?'.$q)->assertOk()->json('data.quote.fingerprint');$account=\App\Models\MaestroCustomerAccount::create(['name'=>'Customer','channel'=>'phone','identifier'=>$d['phone'],'testing'=>false]);$headers=['Authorization'=>'Bearer '.$account->createToken('account',['maestro:customer'])->plainTextToken];$payload=[...$d,'similar_consent'=>true,'quote_fingerprint'=>$quote];$this->postJson('/api/v1/maestro-customer-auth/alternative-bookings',$payload)->assertUnauthorized();$created=$this->postJson('/api/v1/maestro-customer-auth/alternative-bookings',$payload,$headers)->assertCreated();$this->assertDatabaseHas('crm_leads',['public_id'=>$created->json('data.reference'),'maestro_customer_account_id'=>$account->id]);$this->getJson('/api/v1/maestro-customer-auth/enquiries',$headers)->assertOk()->assertJsonPath('data.0.reference',$created->json('data.reference'));$this->assertDatabaseCount('car_rentals',1);
 }

 public function test_vehicle_policy_overrides_fleet_default_in_both_directions():void {
  \Illuminate\Support\Facades\Queue::fake();$v=$this->fleet();$d=$this->requestData($v);$this->postJson('/api/v1/rental/requests',$d)->assertCreated();$q=http_build_query(['pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date']]);$url='/api/v1/rental/vehicles/'.$v->public_id.'/availability?'.$q;$this->getJson($url)->assertJsonPath('data.automatic_alternative',false);$v->update(['automatic_alternative_requests'=>true]);$this->getJson($url)->assertJsonPath('data.automatic_alternative',true);\App\Models\PlatformSetting::updateOrCreate(['group'=>'rental','key'=>'unavailable_requests'],['value'=>['automatic'=>true]]);$v->update(['automatic_alternative_requests'=>false]);$this->getJson($url)->assertJsonPath('data.automatic_alternative',false);$v->update(['automatic_alternative_requests'=>null]);$this->getJson($url)->assertJsonPath('data.automatic_alternative',true);$this->assertDatabaseCount('car_rentals',1);
 }

 public function test_booking_channel_is_recorded_and_quote_bound_to_channel():void {
  \Illuminate\Support\Facades\Queue::fake();$v=$this->fleet();$d=$this->requestData($v);$query=['ids'=>$v->public_id,'pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date'],'pickup_location'=>$d['pickup_location'],'sales_channel'=>'mobile_app'];
  $q=$this->getJson('/api/v1/rental/vehicles?'.http_build_query($query))->assertOk()->json('data.0.quote.fingerprint');
  $this->postJson('/api/v1/rental/requests',[...$d,'sales_channel'=>'website','quote_fingerprint'=>$q])->assertUnprocessable()->assertJsonValidationErrors('quote_fingerprint');
  $this->postJson('/api/v1/rental/requests',[...$d,'sales_channel'=>'mobile_app','quote_fingerprint'=>$q])->assertCreated();$this->assertDatabaseHas('car_rentals',['sales_channel'=>'mobile_app','source'=>'website']);
  $next=[...$d,'pickup_date'=>now()->addDays(10)->toDateString(),'return_date'=>now()->addDays(13)->toDateString()];$this->postJson('/api/v1/rental/requests',[...$next,'sales_channel'=>'whatsapp'])->assertUnprocessable()->assertJsonValidationErrors('sales_channel');
  $staff=$this->adminHeaders();$this->app['auth']->forgetGuards();$this->postJson('/api/v1/rental/admin/requests',[...$next,'sales_channel'=>'whatsapp'],$staff)->assertCreated();$this->assertDatabaseHas('car_rentals',['sales_channel'=>'whatsapp','source'=>'agent']);
 }

 public function test_declared_channel_headers_are_validated_and_recorded():void {
  \Illuminate\Support\Facades\Queue::fake();$v=$this->fleet();$d=$this->requestData($v);$headers=['X-Maestro-Channel'=>'mobile_app','X-Maestro-Platform'=>'ios'];$q=['ids'=>$v->public_id,'pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date'],'pickup_location'=>$d['pickup_location']];$quote=$this->getJson('/api/v1/rental/vehicles?'.http_build_query($q),$headers)->assertOk()->json('data.0.quote.fingerprint');$this->postJson('/api/v1/rental/requests',[...$d,'quote_fingerprint'=>$quote],$headers)->assertCreated();$this->assertDatabaseHas('car_rentals',['sales_channel'=>'mobile_app','app_platform'=>'ios']);$this->getJson('/api/v1/rental/vehicles',['X-Maestro-Channel'=>'mobile_app','X-Maestro-Platform'=>'web'])->assertUnprocessable();$this->getJson('/api/v1/rental/vehicles?sales_channel=website',$headers)->assertUnprocessable();
 }

 public function test_promotions_and_coupons_restrict_channel_and_platform():void {
  \Illuminate\Support\Facades\Queue::fake();$v=$this->fleet();$d=$this->requestData($v);$admin=$this->adminHeaders();$promo=['name'=>'App promo','scope'=>'all','start_date'=>$d['pickup_date'],'end_date'=>$d['return_date'],'minimum_days'=>1,'percentage'=>10,'priority'=>1,'sales_channels'=>['mobile_app'],'app_platforms'=>['ios']];$p=$this->postJson('/api/v1/rental/admin/promotions',$promo,$admin)->assertCreated();$this->patchJson('/api/v1/rental/admin/promotions/'.$p->json('data.public_id'),['active'=>true],$admin)->assertOk();$coupon=['code'=>'IOS10','name'=>'iOS coupon','discount_type'=>'percentage','percentage'=>10,'start_date'=>now()->subDay()->toDateString(),'end_date'=>now()->addDays(20)->toDateString(),'sales_channels'=>['mobile_app'],'app_platforms'=>['ios']];$c=$this->postJson('/api/v1/rental/admin/coupons',$coupon,$admin)->assertCreated();$this->patchJson('/api/v1/rental/admin/coupons/'.$c->json('data.public_id'),['active'=>true],$admin)->assertOk();$query=http_build_query(['ids'=>$v->public_id,'pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date'],'pickup_location'=>$d['pickup_location']]);$ios=['X-Maestro-Channel'=>'mobile_app','X-Maestro-Platform'=>'ios'];$android=['X-Maestro-Channel'=>'mobile_app','X-Maestro-Platform'=>'android'];$this->getJson('/api/v1/rental/vehicles?'.$query,$ios)->assertOk()->assertJsonPath('data.0.quote.discount_amount',30);$this->getJson('/api/v1/rental/vehicles?'.$query,$android)->assertOk()->assertJsonPath('data.0.quote.discount_amount',0);$this->getJson('/api/v1/rental/vehicles?'.$query)->assertOk()->assertJsonPath('data.0.quote.discount_amount',0);$this->getJson('/api/v1/rental/vehicles?'.$query.'&coupon_code=IOS10',$android)->assertUnprocessable();$q=$this->getJson('/api/v1/rental/vehicles?'.$query.'&coupon_code=IOS10',$ios)->assertOk();$this->postJson('/api/v1/rental/requests',[...$d,'coupon_code'=>'IOS10','quote_fingerprint'=>$q->json('data.0.quote.fingerprint')],$ios)->assertCreated();$this->assertDatabaseHas('car_rentals',['sales_channel'=>'mobile_app','app_platform'=>'ios']);
 }

 public function test_new_customer_coupon_requires_verified_account_and_first_booking():void {
  \Illuminate\Support\Facades\Queue::fake();$v=$this->fleet();$d=$this->requestData($v);$admin=$this->adminHeaders();$coupon=['code'=>'NEW10','name'=>'New customer','discount_type'=>'percentage','percentage'=>10,'start_date'=>now()->subDay()->toDateString(),'end_date'=>now()->addDays(20)->toDateString(),'new_customer_days'=>30];$c=$this->postJson('/api/v1/rental/admin/coupons',$coupon,$admin)->assertCreated();$this->patchJson('/api/v1/rental/admin/coupons/'.$c->json('data.public_id'),['active'=>true],$admin)->assertOk();$query=http_build_query(['ids'=>$v->public_id,'pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date'],'pickup_location'=>$d['pickup_location'],'coupon_code'=>'NEW10']);$this->app['auth']->forgetGuards();$this->getJson('/api/v1/rental/vehicles?'.$query)->assertUnprocessable();$account=\App\Models\MaestroCustomerAccount::create(['name'=>'New','channel'=>'email','identifier'=>'new@example.test','testing'=>false]);$h=['Authorization'=>'Bearer '.$account->createToken('customer',['maestro:customer'])->plainTextToken];$quote=$this->getJson('/api/v1/maestro-customer-auth/vehicle-quotes?'.$query,$h)->assertOk()->assertJsonPath('data.0.quote.discount_amount',30);$this->postJson('/api/v1/maestro-customer-auth/bookings',[...$d,'coupon_code'=>'NEW10','quote_fingerprint'=>$quote->json('data.0.quote.fingerprint')],$h)->assertCreated();$next=http_build_query(['ids'=>$v->public_id,'pickup_date'=>now()->addDays(10)->toDateString(),'return_date'=>now()->addDays(13)->toDateString(),'pickup_location'=>$d['pickup_location'],'coupon_code'=>'NEW10']);$this->getJson('/api/v1/maestro-customer-auth/vehicle-quotes?'.$next,$h)->assertUnprocessable();
 }

 public function test_signup_channel_discount_uses_recorded_signup_event():void {
  $v=$this->fleet();$d=$this->requestData($v);$promo=\App\Models\RentalPromotion::create(['name'=>'App signup','scope'=>'all','start_date'=>$d['pickup_date'],'end_date'=>$d['return_date'],'minimum_days'=>1,'percentage'=>10,'priority'=>0,'active'=>true,'signup_channels'=>['mobile_app']]);$a=\App\Models\MaestroCustomerAccount::create(['name'=>'New','channel'=>'email','identifier'=>'signup@example.test','testing'=>false]);$h=['Authorization'=>'Bearer '.$a->createToken('customer',['maestro:customer'])->plainTextToken];$q=http_build_query(['ids'=>$v->public_id,'pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date']]);$this->getJson('/api/v1/maestro-customer-auth/vehicle-quotes?'.$q,$h)->assertOk()->assertJsonPath('data.0.quote.discount_amount',0);\Illuminate\Support\Facades\DB::table('maestro_customer_auth_events')->insert(['maestro_customer_account_id'=>$a->id,'event'=>'signup','sales_channel'=>'mobile_app','verification_method'=>'email','created_at'=>now()]);$this->getJson('/api/v1/maestro-customer-auth/vehicle-quotes?'.$q,$h)->assertOk()->assertJsonPath('data.0.quote.discount_amount',30);
 }

 public function test_catalogue_vehicle_can_be_booked_without_inventing_missing_details():void {
  $vehicle=$this->fleet();$vehicle->update(['status'=>'catalog','year'=>null,'branch'=>null,'plate'=>null,'seats'=>null,'deposit'=>null,'daily_km'=>null,'body_style'=>'SUV','interior_color'=>'Black']);
  $this->getJson('/api/v1/rental/vehicles')->assertOk()->assertJsonFragment(['name'=>$vehicle->name,'status'=>'catalog']);
  $this->getJson('/api/v1/rental/vehicles/'.$vehicle->public_id)->assertOk()->assertJsonPath('data.body_style','SUV');
  $this->getJson('/api/v1/rental/vehicles?pickup_date='.now()->addDays(5)->toDateString().'&return_date='.now()->addDays(7)->toDateString())->assertOk()->assertJsonFragment(['id'=>$vehicle->public_id])->assertJsonPath('data.0.quote.deposit',null);
  $this->postJson('/api/v1/rental/requests',$this->requestData($vehicle))->assertCreated();
  $this->assertNull(\App\Models\CarRental::latest()->first()->deposit);
  $this->postJson('/api/v1/rental/requests',$this->requestData($vehicle))->assertUnprocessable();
  $headers=$this->adminHeaders();$payload=['reference'=>$vehicle->reference,'name'=>$vehicle->name,'brand'=>$vehicle->brand,'year'=>null,'category'=>$vehicle->category,'branch'=>null,'plate'=>null,'color'=>$vehicle->color,'seats'=>null,'daily_rate'=>100,'weekly_rate'=>600,'monthly_rate'=>2000,'deposit'=>null,'daily_km'=>null,'image_url'=>$vehicle->image_url,'status'=>'available'];
  $this->putJson('/api/v1/rental/admin/vehicles/'.$vehicle->public_id,$payload,$headers)->assertUnprocessable();
 }
}
