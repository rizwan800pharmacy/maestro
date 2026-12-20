<?php
namespace Tests\Feature;
use App\Models\{Organization,RentalSupportRequest,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class RentalSupportRequestTest extends TestCase {
 use RefreshDatabase;
 private function headers():array {$user=User::factory()->create();$organization=Organization::create(['name'=>'Maestro','type'=>'platform','status'=>'active']);$organization->memberships()->create(['user_id'=>$user->id,'role_key'=>'platform_admin','status'=>'active']);return ['Authorization'=>'Bearer '.$user->createToken('test')->plainTextToken,'X-Organization-ID'=>$organization->public_id];}
 private function payload():array {return ['type'=>'accident','rental_reference'=>'CUSTOMER-123','name'=>'Sample Guest','phone'=>'+971500001234','email'=>'guest@example.test','location'=>'Dubai','details'=>'Vehicle requires assistance.','police_reference'=>'REPORT-1','odometer'=>1234,'notification_preferences'=>['email'=>true,'sms'=>false,'whatsapp'=>true],'consent'=>true];}
 public function test_signed_in_support_requests_are_private_and_guest_requests_are_not_claimed():void {
  \App\Models\PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>true]]);$a=\App\Models\MaestroCustomerAccount::create(['name'=>'A','channel'=>'email','identifier'=>'a@example.test','testing'=>true]);$b=\App\Models\MaestroCustomerAccount::create(['name'=>'B','channel'=>'email','identifier'=>'b@example.test','testing'=>true]);$ha=['Authorization'=>'Bearer '.$a->createToken('account',['maestro:customer'])->plainTextToken];$hb=['Authorization'=>'Bearer '.$b->createToken('account',['maestro:customer'])->plainTextToken];$path='/api/v1/maestro-customer-auth/support-requests';
  $this->getJson($path)->assertUnauthorized();$this->postJson($path,[...$this->payload(),'maestro_customer_account_id'=>$b->id],$ha)->assertCreated();$this->assertDatabaseHas('rental_support_requests',['maestro_customer_account_id'=>$a->id]);$this->getJson($path,$ha)->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.details','Vehicle requires assistance.')->assertJsonMissingPath('data.0.phone')->assertHeader('Cache-Control','no-store, private');$this->app['auth']->forgetGuards();$this->getJson($path,$hb)->assertOk()->assertJsonCount(0,'data');
  $this->app['auth']->forgetGuards();$this->postJson('/api/v1/rental/service-requests',[...$this->payload(),'maestro_customer_account_id'=>$b->id])->assertCreated();$this->assertDatabaseHas('rental_support_requests',['maestro_customer_account_id'=>null]);
 }
 public function test_support_notifications_are_private_and_only_created_when_status_changes():void {
  \App\Models\PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>true]]);$a=\App\Models\MaestroCustomerAccount::create(['name'=>'A','channel'=>'email','identifier'=>'a@example.test','testing'=>true]);$b=\App\Models\MaestroCustomerAccount::create(['name'=>'B','channel'=>'email','identifier'=>'b@example.test','testing'=>true]);$ha=['Authorization'=>'Bearer '.$a->createToken('account',['maestro:customer'])->plainTextToken];$hb=['Authorization'=>'Bearer '.$b->createToken('account',['maestro:customer'])->plainTextToken];$path='/api/v1/maestro-customer-auth/notifications';
  $ref=$this->postJson('/api/v1/maestro-customer-auth/support-requests',$this->payload(),$ha)->assertCreated()->json('data.reference');$initial=$this->getJson($path,$ha)->assertOk()->assertJsonPath('meta.unread',1)->assertJsonPath('data.0.status','new')->json('data.0.public_id');$this->app['auth']->forgetGuards();$this->getJson($path,$hb)->assertOk()->assertJsonCount(0,'data');$this->patchJson($path.'/'.$initial.'/read',[],$hb)->assertNotFound();$this->app['auth']->forgetGuards();$this->patchJson($path.'/'.$initial.'/read',[],$ha)->assertNoContent();$this->patchJson($path.'/'.$initial.'/read',[],$ha)->assertNoContent();$this->getJson($path,$ha)->assertJsonPath('meta.unread',0);
  $h=$this->headers();$this->app['auth']->forgetGuards();$url='/api/v1/rental/admin/service-requests/'.$ref;$this->patchJson($url,['status'=>'in_progress'],$h)->assertOk();$this->patchJson($url,['status'=>'in_progress'],$h)->assertOk();$this->app['auth']->forgetGuards();$this->getJson($path,$ha)->assertOk()->assertJsonCount(2,'data')->assertJsonPath('meta.unread',1)->assertJsonPath('data.0.status','in_progress');
 }
 public function test_guest_can_submit_case_and_staff_can_review_and_update_it():void {
  $response=$this->postJson('/api/v1/rental/service-requests',$this->payload())->assertCreated()->assertJsonPath('data.status','new');$reference=$response->json('data.reference');
  $this->assertDatabaseHas('rental_support_requests',['public_id'=>$reference,'type'=>'accident','rental_reference'=>'CUSTOMER-123','police_reference'=>'REPORT-1','odometer'=>null]);
  $this->getJson('/api/v1/rental/admin/service-requests')->assertUnauthorized();
  $headers=$this->headers();$this->getJson('/api/v1/rental/admin/service-requests',$headers)->assertOk()->assertJsonPath('data.0.public_id',$reference)->assertJsonPath('data.0.notification_preferences.whatsapp',true);
  $this->app['auth']->forgetGuards();$outsider=User::factory()->create();$wrongHeaders=$headers;$wrongHeaders['Authorization']='Bearer '.$outsider->createToken('other')->plainTextToken;$this->getJson('/api/v1/rental/admin/service-requests',$wrongHeaders)->assertForbidden();$this->app['auth']->forgetGuards();
  $this->patchJson('/api/v1/rental/admin/service-requests/'.$reference,['status'=>'in_progress'],$headers)->assertOk()->assertJsonPath('data.status','in_progress');
  $this->patchJson('/api/v1/rental/admin/service-requests/'.$reference,['status'=>'invented'],$headers)->assertUnprocessable();
 }
 public function test_submission_requires_consent_valid_phone_and_email_for_email_updates():void {
  $this->postJson('/api/v1/rental/service-requests',[...$this->payload(),'consent'=>false])->assertUnprocessable();
  $this->postJson('/api/v1/rental/service-requests',[...$this->payload(),'phone'=>'bad'])->assertUnprocessable();
  $this->postJson('/api/v1/rental/service-requests',[...$this->payload(),'email'=>null])->assertUnprocessable()->assertJsonValidationErrors('email');
  $this->assertSame(0,RentalSupportRequest::count());
 }
 public function test_support_phone_accepts_formatting_but_rejects_invalid_characters():void {
  $this->postJson('/api/v1/rental/service-requests',[...$this->payload(),'phone'=>'+971 (50) 000-1234'])->assertCreated();
  $this->assertDatabaseHas('rental_support_requests',['phone'=>'971500001234']);
  $this->postJson('/api/v1/rental/service-requests',[...$this->payload(),'phone'=>'+971 50 BAD 1234'])->assertUnprocessable()->assertJsonValidationErrors('phone');
  $this->assertSame(1,RentalSupportRequest::count());
 }
 public function test_staff_must_verify_the_rental_before_linking_it_to_a_support_request():void {
  $this->seed(\Database\Seeders\MaestroDemoSeeder::class);$rental=\App\Models\CarRental::with('customer','vehicle')->firstOrFail();
  $reference=$this->postJson('/api/v1/rental/service-requests',[...$this->payload(),'rental_reference'=>$rental->reference])->assertCreated()->json('data.reference');
  $this->assertNull(RentalSupportRequest::where('public_id',$reference)->firstOrFail()->car_rental_id);
  $this->getJson('/api/v1/rental/admin/service-requests-rental-lookup?reference='.$rental->reference)->assertUnauthorized();
  $h=$this->headers();$this->getJson('/api/v1/rental/admin/service-requests-rental-lookup?reference='.$rental->reference,$h)->assertOk()->assertJsonPath('data.customer_phone',$rental->customer->phone)->assertJsonPath('data.vehicle',$rental->vehicle->name);
  $path='/api/v1/rental/admin/service-requests/'.$reference.'/rental';
  $this->putJson($path,['rental_id'=>$rental->public_id,'verified'=>false],$h)->assertUnprocessable();
  $this->putJson($path,['rental_id'=>$rental->public_id,'verified'=>true],$h)->assertOk()->assertJsonPath('data.linked_rental.reference',$rental->reference);
  $this->getJson('/api/v1/rental/admin/service-requests',$h)->assertOk()->assertJsonPath('data.0.linked_rental.reference',$rental->reference);
  $this->assertDatabaseHas('audit_logs',['action'=>'rental.support_request.rental_linked','resource_id'=>$reference]);
 }
 public function test_support_attachments_are_private_and_scoped_to_the_request():void {
  \Illuminate\Support\Facades\Storage::fake('rental_inspections');
  $first=$this->postJson('/api/v1/rental/service-requests',$this->payload())->assertCreated()->json('data.reference');
  $second=$this->postJson('/api/v1/rental/service-requests',$this->payload())->assertCreated()->json('data.reference');
  $path='/api/v1/rental/admin/service-requests/'.$first.'/attachments';$h=$this->headers();
  $temp=tempnam(sys_get_temp_dir(),'maestro-support-');file_put_contents($temp,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/aWQAAAAASUVORK5CYII='));
  try {
   $file=fn()=>new \Illuminate\Http\UploadedFile($temp,'photo.png','image/png',null,true);
   $this->postJson($path,['label'=>'Evidence','attachment'=>$file()])->assertUnauthorized();
   $attachment=$this->postJson($path,['label'=>'Damage photo','attachment'=>$file()],$h)->assertCreated()->json('data.public_id');
   $this->getJson($path,$h)->assertOk()->assertJsonPath('data.0.label','Damage photo')->assertJsonMissingPath('data.0.path');
   $this->get($path.'/'.$attachment,$h)->assertOk()->assertHeader('Cache-Control','no-store, private');
   $this->get('/api/v1/rental/admin/service-requests/'.$second.'/attachments/'.$attachment,$h)->assertNotFound();
   $bad=\Illuminate\Http\UploadedFile::fake()->createWithContent('report.txt','not an allowed attachment');
   $this->postJson($path,['label'=>'Bad file','attachment'=>$bad],$h)->assertUnprocessable();
   $this->assertDatabaseHas('audit_logs',['action'=>'rental.support_attachment.uploaded','resource_id'=>$first]);
   $this->assertCount(1,\Illuminate\Support\Facades\Storage::disk('rental_inspections')->allFiles());
  }finally{@unlink($temp);}
 }
 public function test_customer_can_submit_private_evidence_with_a_support_request():void {
  \Illuminate\Support\Facades\Storage::fake('rental_inspections');$temp=tempnam(sys_get_temp_dir(),'maestro-guest-');
  file_put_contents($temp,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/aWQAAAAASUVORK5CYII='));
  try {
   $file=fn()=>new \Illuminate\Http\UploadedFile($temp,'photo.png','image/png',null,true);
   $bad=\Illuminate\Http\UploadedFile::fake()->createWithContent('bad.txt','not an image');
   $this->post('/api/v1/rental/service-requests',[...$this->payload(),'attachments'=>[$file(),$bad]],['Accept'=>'application/json'])->assertUnprocessable();
   $this->assertDatabaseCount('rental_support_requests',0);$this->assertCount(0,\Illuminate\Support\Facades\Storage::disk('rental_inspections')->allFiles());
   $ref=$this->post('/api/v1/rental/service-requests',[...$this->payload(),'attachments'=>[$file()]],['Accept'=>'application/json'])->assertCreated()->assertJsonMissingPath('data.attachments')->json('data.reference');
   $attachment=\Illuminate\Support\Facades\DB::table('rental_support_attachments')->first();$this->assertSame('Customer attachment 1',$attachment->label);$this->assertNull($attachment->uploaded_by);
   $url='/api/v1/rental/admin/service-requests/'.$ref.'/attachments/'.$attachment->public_id;
   $this->getJson($url)->assertUnauthorized();$this->get($url,$this->headers())->assertOk()->assertHeader('Cache-Control','no-store, private');
  }finally{@unlink($temp);}
 }
 public function test_replacement_is_an_audited_nonbinding_proposal_and_requires_a_linked_active_rental():void {
  $this->seed(\Database\Seeders\MaestroDemoSeeder::class);$rental=\App\Models\CarRental::where('status','active')->firstOrFail();$vehicle=\App\Models\RentalVehicle::where('id','!=',$rental->rental_vehicle_id)->where('status','available')->firstOrFail();
  $reference=$this->postJson('/api/v1/rental/service-requests',[...$this->payload(),'type'=>'replacement'])->assertCreated()->json('data.reference');$h=$this->headers();
  $base='/api/v1/rental/admin/service-requests/'.$reference;$path=$base.'/replacement-proposals';$data=['vehicle_id'=>$vehicle->public_id,'start_date'=>now()->addDays(300)->toDateString(),'end_date'=>now()->addDays(302)->toDateString(),'notes'=>'Check delivery'];
  $this->postJson($path,$data,$h)->assertUnprocessable();
  $this->putJson($base.'/rental',['rental_id'=>$rental->public_id,'verified'=>true],$h)->assertOk();
  $this->postJson($path,[...$data,'vehicle_id'=>$rental->vehicle->public_id],$h)->assertUnprocessable();
  $count=\App\Models\CarRental::count();$proposal=$this->postJson($path,$data,$h)->assertCreated()->assertJsonPath('data.message','Proposal only; no vehicle has been reserved.')->json('data.public_id');
  $this->assertSame($count,\App\Models\CarRental::count());$this->getJson($path,$h)->assertOk()->assertJsonPath('data.0.status','proposed');
  $this->postJson($path,$data,$h)->assertUnprocessable();
  $other=\App\Models\CarRental::where('id','!=',$rental->id)->firstOrFail();$this->putJson($base.'/rental',['rental_id'=>$other->public_id,'verified'=>true],$h)->assertUnprocessable();
  $this->postJson($path.'/'.$proposal.'/reserve',['approved'=>true],$h)->assertUnprocessable();
  $this->postJson($path.'/'.$proposal.'/reserve',['approved'=>true,'approval_notes'=>'Manager approved exchange'],$h)->assertOk()->assertJsonPath('data.status','reserved');
  $query=http_build_query(['ids'=>$vehicle->public_id,'pickup_date'=>$data['start_date'],'return_date'=>$data['end_date']]);
  $this->getJson('/api/v1/rental/vehicles?'.$query)->assertOk()->assertJsonCount(0,'data');
  $this->postJson('/api/v1/rental/requests',['vehicle_id'=>$vehicle->public_id,'name'=>'Test customer','phone'=>'971500009999','pickup_date'=>$data['start_date'],'return_date'=>$data['end_date'],'pickup_location'=>'Dubai branch','consent'=>true])->assertUnprocessable();
  $this->postJson('/api/v1/rental/admin/vehicles/'.$vehicle->public_id.'/maintenance',['start_date'=>$data['start_date'],'end_date'=>$data['end_date'],'reason'=>'Test'],$h)->assertUnprocessable();
  $this->patchJson($base,['status'=>'closed'],$h)->assertUnprocessable();
  $this->assertDatabaseHas('audit_logs',['action'=>'rental.replacement.reserved','resource_id'=>$reference]);
  $this->patchJson($path.'/'.$proposal,[],$h)->assertOk()->assertJsonPath('data.status','cancelled');
  $this->getJson('/api/v1/rental/vehicles?'.$query)->assertOk()->assertJsonCount(1,'data');
  $this->assertDatabaseHas('audit_logs',['action'=>'rental.replacement.proposed','resource_id'=>$reference]);
  $this->assertDatabaseHas('audit_logs',['action'=>'rental.replacement.proposal_cancelled','resource_id'=>$reference]);
 }
 public function test_replacement_handover_blocks_future_dates_until_actual_return():void {
  $this->seed(\Database\Seeders\MaestroDemoSeeder::class);$rental=\App\Models\CarRental::where('status','active')->firstOrFail();$vehicle=\App\Models\RentalVehicle::where('id','!=',$rental->rental_vehicle_id)->where('status','available')->firstOrFail();
  $reference=$this->postJson('/api/v1/rental/service-requests',[...$this->payload(),'type'=>'replacement'])->assertCreated()->json('data.reference');$h=$this->headers();$base='/api/v1/rental/admin/service-requests/'.$reference;$path=$base.'/replacement-proposals';
  $this->putJson($base.'/rental',['rental_id'=>$rental->public_id,'verified'=>true],$h)->assertOk();
  $start=now()->addDays(300)->toDateString();$end=now()->addDays(302)->toDateString();
  $id=$this->postJson($path,['vehicle_id'=>$vehicle->public_id,'start_date'=>$start,'end_date'=>$end],$h)->assertCreated()->json('data.public_id');
  $this->postJson($path.'/'.$id.'/reserve',['approved'=>true,'approval_notes'=>'Approved by manager'],$h)->assertOk();
  $this->postJson($path.'/'.$id.'/handover',['odometer'=>$vehicle->odometer,'fuel_percent'=>80],$h)->assertUnprocessable();
  $this->travel(300)->days();
  $maintenancePath='/api/v1/rental/admin/vehicles/'.$vehicle->public_id.'/maintenance';
  $maintenance=$this->postJson($maintenancePath,['start_date'=>now()->addDays(5)->toDateString(),'end_date'=>now()->addDays(6)->toDateString(),'reason'=>'Service'],$h)->assertCreated()->json('data.public_id');
  $this->postJson($path.'/'.$id.'/handover',['odometer'=>$vehicle->odometer,'fuel_percent'=>80],$h)->assertUnprocessable();
  $this->deleteJson($maintenancePath.'/'.$maintenance,[],$h)->assertNoContent();
  $this->postJson($path.'/'.$id.'/handover',['odometer'=>$vehicle->odometer,'fuel_percent'=>80],$h)->assertOk()->assertJsonPath('data.status','active');
  $later=http_build_query(['ids'=>$vehicle->public_id,'pickup_date'=>now()->addDays(10)->toDateString(),'return_date'=>now()->addDays(11)->toDateString()]);$this->getJson('/api/v1/rental/vehicles?'.$later)->assertJsonCount(0,'data');
  $this->patchJson($path.'/'.$id,[],$h)->assertUnprocessable();$this->patchJson($base,['status'=>'closed'],$h)->assertUnprocessable();
  $branch=\App\Models\RentalLocation::where('name','Dubai')->firstOrFail();$return=['actual_return_branch_id'=>$branch->public_id,'odometer'=>$vehicle->odometer+100,'fuel_percent'=>40,'safe_to_rent'=>true];
  $this->postJson($path.'/'.$id.'/return',$return,$h)->assertOk()->assertJsonPath('data.status','returned');$this->getJson('/api/v1/rental/vehicles?'.$later)->assertJsonCount(1,'data');
  $this->assertSame('active',$rental->fresh()->status);$this->assertDatabaseHas('audit_logs',['action'=>'rental.replacement.returned','resource_id'=>$reference]);
 }
}
