<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\RentalVehicle;
use App\Models\RentalCustomer;
use App\Models\CarRental;
use App\Models\RentalMaintenanceBlock;
use App\Models\RentalLocation;
use App\Services\RentalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class RentalController extends Controller {
 private function dates(Request $r, bool $required=false): array {
  $data=$r->validate(['pickup_date'=>[$required?'required':'nullable','required_with:return_date','date_format:Y-m-d'], 'return_date'=>[$required?'required':'nullable','required_with:pickup_date','date_format:Y-m-d','after:pickup_date'],'rate_period'=>['nullable','in:daily,weekly,monthly']]);
  if(!empty($data['pickup_date'])&&!empty($data['return_date'])&&\Carbon\CarbonImmutable::parse($data['pickup_date'])->diffInDays(\Carbon\CarbonImmutable::parse($data['return_date']))>366)throw \Illuminate\Validation\ValidationException::withMessages(['return_date'=>'Rental requests cannot exceed 366 days.']);
  return $data;
 }
 public function vehicles(Request $r) {
  $d=$this->dates($r);$d['maestro_customer_account_id']=$r->attributes->get('maestro_customer_account_id'); $f=$r->validate(['q'=>['nullable','string','max:120'],'branch'=>['nullable','string','max:80',Rule::exists('rental_locations','name')->where('active',true)],'return_branch_id'=>['nullable','string','size:26',Rule::exists('rental_locations','public_id')->where('active',true)],'pickup_location'=>['nullable','string','max:200'],'extras'=>['nullable','string','max:1349','regex:/^[0-9A-HJKMNP-TV-Z,]+$/i'],'category'=>['nullable','in:Economy,Sedan,SUV,Luxury,Sports,Pickup'],'max_daily_rate'=>['nullable','numeric','min:0'],'ids'=>['nullable','string','max:500'],'sort'=>['nullable','in:newest'],'coupon_code'=>['nullable','string','max:40','regex:/^[A-Za-z0-9_-]+$/'],'sales_channel'=>['sometimes',Rule::in(['website','mobile_app'])]]);$d['sales_channel']=$f['sales_channel']??'website';$d['app_platform']=$r->validate(['app_platform'=>['nullable',Rule::in(['web','android','ios'])]])['app_platform']??null;if(!empty($f['coupon_code']))$d['coupon_code']=strtoupper($f['coupon_code']);if(!empty($f['return_branch_id']))$d['return_branch_id']=$f['return_branch_id'];if(!empty($f['pickup_location']))$d['pickup_location']=$f['pickup_location'];if(!empty($f['extras'])){$d['extra_ids']=explode(',',$f['extras']);if(count($d['extra_ids'])>50)throw \Illuminate\Validation\ValidationException::withMessages(['extra_ids'=>'Too many extras selected.']);}
  if (!empty($d['pickup_date'])) app(\App\Services\RentalHoldService::class)->expireDue();
  $q=RentalVehicle::whereIn('status',['available','catalog']);
  if($s=$f['q']??null) $q->where(fn($q)=>$q->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($s).'%'])->orWhereRaw('LOWER(brand) LIKE ?', ['%'.mb_strtolower($s).'%']));
  foreach(['branch','category'] as $key) if($r->filled($key))$q->where($key,$f[$key]);
  if($r->filled('max_daily_rate')) $q->where('daily_rate','<=',$f['max_daily_rate']);
  if($r->filled('ids'))$q->whereIn('public_id',explode(',',$f['ids']));
  if(!empty($d['pickup_date'])) { $q->whereDoesntHave('rentals',fn($b)=>$b->whereIn('status',RentalService::BLOCKING)->where('pickup_date','<',$d['return_date'])->where('return_date','>',$d['pickup_date']))->whereDoesntHave('maintenanceBlocks',fn($b)=>$b->whereDate('start_date','<',$d['return_date'])->whereDate('end_date','>',$d['pickup_date']))->whereDoesntHave('replacementProposals',fn($b)=>$b->blockingBetween($d['pickup_date'],$d['return_date'])); }
  if(!empty($d['pickup_date'])){$days=(int)\Carbon\CarbonImmutable::parse($d['pickup_date'])->diffInDays(\Carbon\CarbonImmutable::parse($d['return_date']));$q->where('minimum_rental_days','<=',$days);}
  $vehicles=($f['sort']??null)==='newest' ? $q->orderByDesc('created_at')->orderByDesc('id')->limit(100)->get() : $q->orderBy('daily_rate')->limit(100)->get();
  return response()->json(['data'=>$vehicles->map(function($v)use($d){$a=$v->only(['public_id','reference','name','brand','year','category','branch','color','seats','bags','transmission','fuel','daily_rate','weekly_rate','monthly_rate','deposit','daily_km','status','minimum_rental_days','image_url','listing_image_url','image_gallery','video_url','description','description_ar','features','features_ar','body_style','doors','engine','interior_color','created_at']);$a['id']=$v->public_id; if(!empty($d['pickup_date'])){$service=app(RentalService::class);$a['quote']=$service->quote($v,$d);$a['quote']['fingerprint']=$service->quoteFingerprint($v,$d,$a['quote']);}return $a;}),'meta'=>['count'=>$vehicles->count(),'hold_minutes'=>app(\App\Services\RentalHoldService::class)->durationMinutes(),'demo'=>true,'availability'=>'Date ranges exclude requested, confirmed and active rentals; return date is exclusive.','public_url'=>config('rental.public_url')]]);
 }
 public function show(RentalVehicle $vehicle) { abort_unless(in_array($vehicle->status,['available','catalog'],true),404);return response()->json(['data'=>$vehicle->makeHidden(['id','plate','odometer'])]); }
 public function publicAvailability(Request $request,RentalVehicle $vehicle,RentalService $service) {
  $d=$this->dates($request,true);$request->validate(['pickup_date'=>['after_or_equal:today']]);
  app(\App\Services\RentalHoldService::class)->expireDue();
  return response()->json(['data'=>[...$service->availability($vehicle,$d['pickup_date'],$d['return_date']),'automatic_alternative'=>$service->autoAlternativeEnabled($vehicle)]])->header('Cache-Control','no-store');
 }
 public function alternativeQuote(Request $request,RentalVehicle $vehicle,RentalService $service) {
  $d=$this->dates($request,true);$d['maestro_customer_account_id']=$request->attributes->get('maestro_customer_account_id');$request->validate(['pickup_date'=>['after_or_equal:today']]);
  $input=$request->validate(['pickup_location'=>['nullable','string','max:200'],'return_branch_id'=>['nullable','string','size:26',Rule::exists('rental_locations','public_id')->where('active',true)],'extras'=>['nullable','string','max:1349','regex:/^[0-9A-HJKMNP-TV-Z,]+$/i'],'coupon_code'=>['nullable','string','max:40','regex:/^[A-Za-z0-9_-]+$/'],'sales_channel'=>['sometimes',Rule::in(['website','mobile_app'])]]);$d['sales_channel']=$input['sales_channel']??'website';$d['app_platform']=$request->validate(['app_platform'=>['nullable',Rule::in(['web','android','ios'])]])['app_platform']??null;
  if(!empty($input['extras'])){$d['extra_ids']=explode(',',$input['extras']);if(count($d['extra_ids'])>50)throw \Illuminate\Validation\ValidationException::withMessages(['extra_ids'=>'Too many extras selected.']);}
  foreach(['pickup_location','return_branch_id'] as $key)if(!empty($input[$key]))$d[$key]=$input[$key];if(!empty($input['coupon_code']))$d['coupon_code']=strtoupper($input['coupon_code']);
  app(\App\Services\RentalHoldService::class)->expireDue();$availability=$service->availability($vehicle,$d['pickup_date'],$d['return_date']);
  if($availability['available']||$availability['reason']==='minimum_duration')throw \Illuminate\Validation\ValidationException::withMessages(['vehicle_id'=>'Please check vehicle availability again.']);
  $quote=$service->quote($vehicle,$d);$quote['fingerprint']=$service->quoteFingerprint($vehicle,$d,$quote);return response()->json(['data'=>['quote'=>$quote,'automatic_alternative'=>$service->autoAlternativeEnabled($vehicle)]])->header('Cache-Control','no-store');
 }
 public function unavailableSettings(){return response()->json(['data'=>['automatic'=>app(RentalService::class)->autoAlternativeEnabled()]]);}
 public function updateUnavailableSettings(Request $request){$data=$request->validate(['automatic'=>['required','boolean']]);DB::transaction(function()use($request,$data){$before=app(RentalService::class)->autoAlternativeEnabled();\App\Models\PlatformSetting::updateOrCreate(['group'=>'rental','key'=>'unavailable_requests'],['value'=>['automatic'=>(bool)$data['automatic']],'updated_by'=>$request->user()->id]);DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>'rental.unavailable_settings.updated','resource_type'=>'rental_settings','resource_id'=>'unavailable_requests','before'=>json_encode(['automatic'=>$before]),'after'=>json_encode(['automatic'=>(bool)$data['automatic']]),'request_id'=>$request->header('X-Request-ID'),'ip_address'=>$request->ip(),'created_at'=>now()]);});return $this->unavailableSettings();}
 public function locations() { return response()->json(['data'=>RentalLocation::where('active',true)->orderBy('name')->get(['public_id','name','name_ar'])]); }
 public function offers(Request $r,RentalService $service) {
  $d=$r->validate(['pickup_date'=>['nullable','date_format:Y-m-d','after_or_equal:today'],'sales_channel'=>['sometimes',Rule::in(['website','mobile_app'])]]);$start=\Carbon\CarbonImmutable::parse($d['pickup_date']??now('Asia/Dubai')->toDateString())->startOfDay();app(\App\Services\RentalHoldService::class)->expireDue();
  $vehicles=RentalVehicle::where('status','available')->orderBy('daily_rate')->limit(100)->get();$result=[];
  foreach($vehicles as $vehicle){$options=[];foreach([1,7,30] as $days){$end=$start->addDays($days)->toDateString();$data=['pickup_date'=>$start->toDateString(),'return_date'=>$end,'pickup_location'=>$vehicle->branch.' branch','sales_channel'=>$d['sales_channel']??'website','app_platform'=>$r->validate(['app_platform'=>['nullable',Rule::in(['web','android','ios'])]])['app_platform']??null];$available=!$vehicle->rentals()->whereIn('status',RentalService::BLOCKING)->where('pickup_date','<',$end)->where('return_date','>',$data['pickup_date'])->exists()&&!$vehicle->maintenanceBlocks()->whereDate('start_date','<',$end)->whereDate('end_date','>',$data['pickup_date'])->exists()&&!$vehicle->replacementProposals()->blockingBetween($data['pickup_date'],$end)->exists();if(!$available||$days<(int)$vehicle->minimum_rental_days)continue;$daily=$service->quote($vehicle,$data);$best=$daily;if($days===7||$days===30){$period=$service->quote($vehicle,[...$data,'rate_period'=>$days===7?'weekly':'monthly']);if($period['total_amount']<$best['total_amount'])$best=$period;}$base=(int)round($daily['subtotal']*100);$baseTotal=($base+($daily['vat_enabled']?intdiv($base*5+50,100):0))/100;$saving=round($baseTotal-$best['total_amount'],2);if($saving>0)$options[]=['days'=>$days,'pickup_date'=>$data['pickup_date'],'return_date'=>$end,'total_amount'=>$best['total_amount'],'original_total'=>$baseTotal,'saving'=>$saving,'rate_period'=>$best['rate_period'],'discount_label'=>$best['promotion']['name']??($best['discount_amount']>0?'duration_discount':null)];}if($options)$result[]=['id'=>$vehicle->public_id,'name'=>$vehicle->name,'branch'=>$vehicle->branch,'category'=>$vehicle->category,'image_url'=>$vehicle->image_url,'options'=>$options];}
  return response()->json(['data'=>$result,'meta'=>['pickup_date'=>$start->toDateString(),'currency'=>'AED','deposit_excluded'=>true]]);
 }
 public function adminLocations() { return response()->json(['data'=>RentalLocation::orderBy('name')->get(['public_id','name','name_ar','active'])]); }
 public function storeLocation(Request $request) {
  $data=$request->validate(['name'=>['required','string','max:80',Rule::unique('rental_locations','name')],'name_ar'=>['nullable','string','max:120']]);
  return response()->json(['data'=>RentalLocation::create($data)->only(['public_id','name','name_ar','active'])],201);
 }
 public function updateLocation(Request $request,RentalLocation $location) {
  $data=$request->validate(['name_ar'=>['nullable','string','max:120'],'active'=>['required','boolean']]);
  return DB::transaction(function()use($location,$data){
   $location=RentalLocation::whereKey($location->id)->lockForUpdate()->firstOrFail();
   if(!$data['active'] && RentalVehicle::where('branch',$location->name)->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['active'=>'Move this location’s vehicles to another branch before deactivating it.']);
   if(!$data['active'] && CarRental::where('return_branch_id',$location->id)->whereIn('status',RentalService::BLOCKING)->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['active'=>'Resolve bookings returning to this branch before deactivating it.']);
   $location->update($data);return response()->json(['data'=>$location->only(['public_id','name','name_ar','active'])]);
  });
 }
 public function requestRental(Request $r, RentalService $service) {
  $this->dates($r,true);
  if(is_string($r->input('coupon_code')))$r->merge(['coupon_code'=>strtoupper(trim($r->input('coupon_code')))]);
  $phone=$r->input('phone');
  if(is_string($phone) && strlen($phone)<=32 && preg_match('/^\+?[0-9 ().-]+$/D',$phone)) $r->merge(['phone'=>preg_replace('/[^0-9]/','',$phone)]);
  $staff=$r->attributes->get('rental_source')==='agent';$d=$r->validate(['sales_channel'=>['sometimes',Rule::in($staff?['staff','phone','whatsapp','walk_in']:['website','mobile_app'])],'vehicle_id'=>['required','exists:rental_vehicles,public_id'],'name'=>['required','string','max:120'],'phone'=>['required','regex:/^[+]?[0-9]{8,15}$/'],'email'=>['nullable','email','max:180'],'customer_type'=>['nullable','in:resident,tourist,corporate'],'pickup_date'=>['required','date_format:Y-m-d','after_or_equal:today'],'return_date'=>['required','date_format:Y-m-d','after:pickup_date'],'rate_period'=>['nullable','in:daily,weekly,monthly'],'pickup_location'=>['required','string','max:200'],'return_location'=>['nullable','string','max:200'],'return_branch_id'=>['nullable','string','size:26',Rule::exists('rental_locations','public_id')->where('active',true)],'notes'=>['nullable','string','max:2000'],'extra_ids'=>['nullable','array','max:50'],'extra_ids.*'=>['required','string','size:26','distinct'],'coupon_code'=>['nullable','string','max:40','regex:/^[A-Z0-9_-]+$/'],'quote_fingerprint'=>['nullable','string','size:64','regex:/^[a-f0-9]{64}$/'],'consent'=>['accepted'],'locale'=>['nullable','in:en,ar'],'attribution'=>['nullable','array'],'attribution.utm_source'=>['nullable','string','max:120'],'attribution.utm_medium'=>['nullable','string','max:120'],'attribution.utm_campaign'=>['nullable','string','max:180'],'attribution.utm_content'=>['nullable','string','max:180']]);
  if($r->attributes->get('rental_source','website')==='website')app(\App\Services\BookingHumanVerification::class)->verify($r);
  $platform=$r->validate(['app_platform'=>['nullable',Rule::in(['web','android','ios'])]]);$d['app_platform']=$platform['app_platform']??null;$d['source']=$r->attributes->get('rental_source','website');$d['sales_channel']=$d['sales_channel']??($staff?'staff':'website');
  $d['maestro_customer_account_id']=$r->attributes->get('maestro_customer_account_id');
  $d['maestro_testing_account_id']=$r->attributes->get('maestro_testing_account_id');
  $rental=$service->reserve($d);
  return response()->json(['data'=>['id'=>$rental->public_id,'reference'=>$rental->reference,'status'=>$rental->status,'hold_expires_at'=>$rental->hold_expires_at?->toIso8601String(),'total_amount'=>$rental->total_amount,'deposit'=>$rental->deposit,'message'=>'Request received. The vehicle is held temporarily; an agent must confirm your booking. No payment has been taken.']],201);
 }
 public function alternativeRequest(Request $request,RentalService $service) {
  $this->dates($request,true);$phone=$request->input('phone');if(is_string($phone)&&strlen($phone)<=32&&preg_match('/^\+?[0-9 ().-]+$/D',$phone))$request->merge(['phone'=>preg_replace('/[^0-9]/','',$phone)]);
  if(is_string($request->input('coupon_code')))$request->merge(['coupon_code'=>strtoupper(trim($request->input('coupon_code')))]);
  $d=$request->validate(['sales_channel'=>['sometimes',Rule::in(['website','mobile_app'])],'vehicle_id'=>['required','exists:rental_vehicles,public_id'],'name'=>['required','string','max:120'],'phone'=>['required','regex:/^[+]?[0-9]{8,15}$/'],'email'=>['nullable','email','max:180'],'customer_type'=>['nullable','in:resident,tourist,corporate'],'pickup_date'=>['required','date_format:Y-m-d','after_or_equal:today'],'return_date'=>['required','date_format:Y-m-d','after:pickup_date'],'rate_period'=>['nullable','in:daily,weekly,monthly'],'pickup_location'=>['required','string','max:200'],'return_branch_id'=>['nullable','string','size:26',Rule::exists('rental_locations','public_id')->where('active',true)],'notes'=>['nullable','string','max:2000'],'extra_ids'=>['nullable','array','max:50'],'extra_ids.*'=>['required','string','size:26','distinct'],'coupon_code'=>['nullable','string','max:40','regex:/^[A-Z0-9_-]+$/'],'quote_fingerprint'=>['required','string','size:64','regex:/^[a-f0-9]{64}$/'],'consent'=>['accepted'],'similar_consent'=>['sometimes','boolean'],'locale'=>['nullable','in:en,ar'],'attribution'=>['nullable','array'],'attribution.utm_source'=>['nullable','string','max:120'],'attribution.utm_medium'=>['nullable','string','max:120'],'attribution.utm_campaign'=>['nullable','string','max:180'],'attribution.utm_content'=>['nullable','string','max:180']]);
  $platform=$request->validate(['app_platform'=>['nullable',Rule::in(['web','android','ios'])]]);$d['app_platform']=$platform['app_platform']??null;$d['sales_channel']=$d['sales_channel']??'website';app(\App\Services\BookingHumanVerification::class)->verify($request);
  $lead=DB::transaction(function()use($request,$service,$d){
   $v=RentalVehicle::where('public_id',$d['vehicle_id'])->lockForUpdate()->firstOrFail();app(\App\Services\RentalHoldService::class)->expireForLockedVehicle($v->id);$state=$service->availability($v,$d['pickup_date'],$d['return_date']);
   if($state['available']||$state['reason']==='minimum_duration')throw \Illuminate\Validation\ValidationException::withMessages(['vehicle_id'=>'Please check vehicle availability again.']);
   $automatic=$service->autoAlternativeEnabled($v);if(!$automatic&&!($d['similar_consent']??false))throw \Illuminate\Validation\ValidationException::withMessages(['similar_consent'=>'Please choose whether you want a similar car.']);
   $quote=$service->quote($v,$d);if(!hash_equals($service->quoteFingerprint($v,$d,$quote),$d['quote_fingerprint']))throw \Illuminate\Validation\ValidationException::withMessages(['quote_fingerprint'=>'Your estimate has changed. Please review it again.']);
   $form=\App\Models\MarketingForm::where('slug','rental-enquiry')->where('status','published')->first();$version=$form?->versions()->where('version',$form->current_version)->first();abort_unless($form&&$version,503,'Requests are temporarily unavailable.');
   $returnBranch=!empty($d['return_branch_id'])?RentalLocation::where('public_id',$d['return_branch_id'])->value('name'):null;
   $account=$request->attributes->get('maestro_customer_account_id');$lead=\App\Models\CrmLead::create(['maestro_customer_account_id'=>$account,'marketing_form_id'=>$form->id,'marketing_form_version_id'=>$version->id,'status'=>'new','name'=>$d['name'],'phone'=>$d['phone'],'email'=>$d['email']??null,'message'=>'Alternative car requested for '.$v->name.' ('.$d['pickup_date'].' to '.$d['return_date'].').','data'=>['subject'=>'Alternative vehicle request','request_type'=>'alternative_vehicle','sales_channel'=>$d['sales_channel'],'app_platform'=>$d['app_platform'],'vehicle_id'=>$v->public_id,'vehicle_name'=>$v->name,'pickup_date'=>$d['pickup_date'],'return_date'=>$d['return_date'],'pickup_location'=>$d['pickup_location'],'return_location'=>$returnBranch,'customer_type'=>$d['customer_type']??'resident','notes'=>$d['notes']??null,'quote'=>$quote,'automatic'=>$automatic],'attribution'=>$d['attribution']??[],'consent_text'=>'I agree to be contacted about this rental request.','consented_at'=>now(),'ip_hash'=>hash_hmac('sha256',(string)$request->ip(),config('app.key'))]);
   if(!$request->attributes->get('maestro_testing_account_id'))app(\App\Services\MaestroStaffNotificationService::class)->queue('enquiry_received',$lead->public_id);
   return $lead;
  });
  return response()->json(['data'=>['reference'=>$lead->public_id,'status'=>'request_received','alternative_request'=>true,'message'=>'Request received. Our team will confirm a suitable vehicle and final terms. No payment was taken.']],201);
 }
 public function agentRequest(Request $r,RentalService $service) { $r->attributes->set('rental_source','agent');return $this->requestRental($r,$service); }
 public function whatsappEnquiry(Request $r) {
  $d=$r->validate(['vehicle_id'=>['required','exists:rental_vehicles,public_id'],'attribution'=>['nullable','array'],'attribution.utm_source'=>['nullable','string','max:120'],'attribution.utm_medium'=>['nullable','string','max:120'],'attribution.utm_campaign'=>['nullable','string','max:180'],'attribution.utm_content'=>['nullable','string','max:180'],'attribution.utm_term'=>['nullable','string','max:180'],'attribution.fbclid'=>['nullable','string','max:255']]);
  $vehicle=RentalVehicle::where('public_id',$d['vehicle_id'])->whereIn('status',['available','catalog'])->firstOrFail();
  $settings=\App\Models\PlatformSetting::where('group','integrations')->where('key','channels')->first()?->value ?? [];
  $phone=preg_replace('/\D+/','',(string)($settings['whatsapp_business_phone']??''));
  abort_unless(preg_match('/^[1-9][0-9]{7,14}$/',$phone),503,'WhatsApp is not configured. Please use the rental request form.');
  $form=\App\Models\MarketingForm::where('slug','rental-enquiry')->where('status','published')->first();
  $version=$form?->versions()->where('version',$form->current_version)->first();
  abort_unless($form && $version,503,'Enquiries are temporarily unavailable. Please try again.');
  $lead=\App\Models\CrmLead::create(['marketing_form_id'=>$form->id,'marketing_form_version_id'=>$version->id,'status'=>'new','name'=>'WhatsApp visitor','message'=>'WhatsApp button clicked for '.$vehicle->name.'; message not yet confirmed.','data'=>['vehicle_id'=>$vehicle->public_id,'vehicle_name'=>$vehicle->name,'enquiry_channel'=>'whatsapp','whatsapp_status'=>'unconfirmed'],'attribution'=>array_merge($d['attribution']??[],['source_channel'=>'whatsapp']),'consent_text'=>'Anonymous WhatsApp enquiry click; no contact details supplied.','consented_at'=>now(),'ip_hash'=>hash_hmac('sha256',(string)$r->ip(),config('app.key'))]);
  return response()->json(['data'=>['reference'=>$lead->public_id,'phone'=>$phone]],201);
 }
 public function dashboard() {
  app(\App\Services\RentalHoldService::class)->expireDue();
  $rentals=CarRental::with('vehicle','customer','actualReturnBranch','account:id,public_id')->latest()->get();$accountIds=$rentals->pluck('maestro_customer_account_id')->filter()->unique()->values();$docs=DB::table('maestro_account_documents')->whereIn('maestro_customer_account_id',$accountIds)->get(['maestro_customer_account_id','type','review_status'])->groupBy('maestro_customer_account_id');
  $rentals->each(function($rental)use($docs){$rental->setAttribute('website_account_id',$rental->account?->public_id);$items=$docs->get($rental->maestro_customer_account_id,collect())->keyBy('type');$rental->setAttribute('account_document_status',$rental->maestro_customer_account_id?['driving_licence'=>$items->get('driving_licence')?->review_status??'missing','identity'=>$items->get('identity')?->review_status??'missing','visa'=>$items->get('visa')?->review_status??'missing']:null);$rental->unsetRelation('account');});
  return response()->json(['data'=>['vehicles'=>RentalVehicle::orderBy('name')->get(),'customers'=>RentalCustomer::orderBy('name')->get(),'rentals'=>$rentals,'counts'=>['fleet'=>RentalVehicle::count(),'customers'=>RentalCustomer::count(),'active'=>CarRental::where('status','active')->count(),'requests'=>CarRental::where('status','requested')->count(),'confirmed'=>CarRental::where('status','confirmed')->count(),'rental_value'=>(float)CarRental::whereIn('status',['confirmed','active','completed'])->sum('total_amount')]]]);
 }
 public function customerAccounts() {
  $q=\App\Models\MaestroCustomerAccount::query();if(!app()->environment(['local','testing']))$q->where('testing',false);$accounts=$q->orderByDesc('id')->get();
  $events=DB::table('maestro_customer_auth_events')->whereIn('maestro_customer_account_id',$accounts->pluck('id'))->orderByDesc('id')->get(['maestro_customer_account_id','event','sales_channel','app_platform','verification_method','created_at'])->groupBy('maestro_customer_account_id');
  return response()->json(['data'=>$accounts->map(function($a)use($events){$history=$events->get($a->id,collect());$signup=$history->firstWhere('event','signup');$last=$history->first();return ['public_id'=>$a->public_id,'name'=>$a->name,'channel'=>$a->channel,'identifier'=>$a->identifier,'profile_email'=>$a->profile_email,'testing'=>$a->testing,'created_at'=>$a->created_at,'signup_sales_channel'=>$signup?->sales_channel,'last_auth_sales_channel'=>$last?->sales_channel,'last_auth_at'=>$last?->created_at];})]);
 }
 public function customerAuthEvents(\App\Models\MaestroCustomerAccount $account) {if($account->testing&&!app()->environment(['local','testing']))abort(404);return response()->json(['data'=>DB::table('maestro_customer_auth_events')->where('maestro_customer_account_id',$account->id)->orderByDesc('id')->paginate(50,['event','sales_channel','app_platform','verification_method','created_at'])]);}

 public function vatSettings() {return response()->json(['data'=>['enabled'=>app(RentalService::class)->vatEnabled(),'rate'=>5]]);}
 public function updateVatSettings(Request $request) {
  $data=$request->validate(['enabled'=>['required','boolean']]);
  DB::transaction(function()use($request,$data){$before=app(RentalService::class)->vatEnabled();\App\Models\PlatformSetting::updateOrCreate(['group'=>'rental','key'=>'vat'],['value'=>['enabled'=>(bool)$data['enabled']],'updated_by'=>$request->user()->id]);DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>'rental.vat_settings.updated','resource_type'=>'rental_settings','resource_id'=>'vat','before'=>json_encode(['enabled'=>$before]),'after'=>json_encode(['enabled'=>(bool)$data['enabled']]),'request_id'=>$request->header('X-Request-ID'),'ip_address'=>$request->ip(),'created_at'=>now()]);});
  return $this->vatSettings();
 }
 public function holdSettings() { return response()->json(['data'=>['minutes'=>app(\App\Services\RentalHoldService::class)->durationMinutes()]]); }
 public function updateHoldSettings(Request $request) {
  $data=$request->validate(['minutes'=>['required','integer','min:1','max:10080']]);
  DB::transaction(function()use($request,$data){
   $before=app(\App\Services\RentalHoldService::class)->durationMinutes();
   \App\Models\PlatformSetting::updateOrCreate(['group'=>'rental','key'=>'holds'],['value'=>['minutes'=>(int)$data['minutes']],'updated_by'=>$request->user()->id]);
   DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>'rental.hold_settings.updated','resource_type'=>'rental_settings','resource_id'=>'holds','before'=>json_encode(['minutes'=>$before]),'after'=>json_encode(['minutes'=>(int)$data['minutes']]),'request_id'=>$request->header('X-Request-ID'),'ip_address'=>$request->ip(),'created_at'=>now()]);
  });
  return $this->holdSettings();
 }
 public function storeVehicle(Request $r) { $d=$r->validate($this->vehicleRules());$this->checkVehicleReady($d);$v=RentalVehicle::create($d);return response()->json(['data'=>$v],201); }
 private function vehicleRules(?RentalVehicle $v=null): array {
  return ['reference'=>['required','string','max:40',Rule::unique('rental_vehicles')->ignore($v?->id)],'name'=>['required','string','max:180'],'brand'=>['required','string','max:80'],'year'=>['nullable','integer','between:1900,2100'],'category'=>['required','in:Economy,Sedan,SUV,Luxury,Sports,Pickup'],'branch'=>['nullable',Rule::exists('rental_locations','name')->where('active',true)],'plate'=>['nullable','string','max:40',Rule::unique('rental_vehicles')->ignore($v?->id)],'color'=>['required','string','max:40'],'seats'=>['nullable','integer','between:1,99'],'bags'=>['nullable','integer','between:0,20'],'daily_rate'=>['required','numeric','min:1'],'weekly_rate'=>['required','numeric','min:1'],'monthly_rate'=>['required','numeric','min:1'],'deposit'=>['nullable','numeric','min:0'],'image_url'=>['required','string','max:1000','regex:~^(?:/assets/maestro/|/backend/api/v1/media/[0-9A-HJKMNP-TV-Z]{26}/file$|https://)~'],'listing_image_url'=>['nullable','string','max:1000','regex:~^(?:/assets/maestro/|/backend/api/v1/media/[0-9A-HJKMNP-TV-Z]{26}/file$|https://)~'],'image_gallery'=>['nullable','array','max:50'],'image_gallery.*'=>['required','string','max:1000','regex:~^(?:/assets/maestro/|/backend/api/v1/media/[0-9A-HJKMNP-TV-Z]{26}/file$|https://)~'],'video_url'=>['nullable','string','max:1000','regex:~^(?:/assets/maestro/|/backend/api/v1/media/[0-9A-HJKMNP-TV-Z]{26}/file$|https://)~'],'description'=>['nullable','string','max:3000'],'description_ar'=>['nullable','string','max:3000'],'features'=>['nullable','array','max:100'],'features.*'=>['required','string','max:2000'],'features_ar'=>['nullable','array','max:100'],'features_ar.*'=>['required','string','max:2000'],'body_style'=>['nullable','string','max:100'],'doors'=>['nullable','integer','between:1,20'],'engine'=>['nullable','string','max:150'],'interior_color'=>['nullable','string','max:100'],'transmission'=>['nullable','string','max:100'],'fuel'=>['nullable','string','max:100'],'status'=>['required','in:available,maintenance,inactive,catalog'],'automatic_alternative_requests'=>['nullable','boolean'],'minimum_rental_days'=>['sometimes','integer','between:1,366'],'daily_km'=>['nullable','integer','min:0'],'odometer'=>['sometimes','integer','min:0']];
 }
 private function checkVehicleReady(array $d):void {if(($d['status']??null)==='available'){foreach(['year','branch','plate','seats','deposit','daily_km'] as $key)if(!array_key_exists($key,$d)||$d[$key]===null||$d[$key]==='')throw \Illuminate\Validation\ValidationException::withMessages([$key=>'Complete this field before marking the vehicle available.']);}}
 public function updateVehicle(Request $r,RentalVehicle $vehicle) { $data=$r->validate($this->vehicleRules($vehicle));if($vehicle->status!=='available')$this->checkVehicleReady(array_merge($vehicle->only(['status','year','branch','plate','seats','deposit','daily_km']),$data));$vehicle->update($data);return response()->json(['data'=>$vehicle]); }
 public function storeCustomer(Request $r) { $r->merge(['phone'=>preg_replace('/[^0-9]/','',(string)$r->phone)]); $d=$r->validate(['name'=>['required','string','max:120'],'phone'=>['required','regex:/^[+]?[0-9]{8,15}$/',Rule::unique('rental_customers')->where('testing',false)],'email'=>['nullable','email','max:180'],'nationality'=>['nullable','string','max:80'],'type'=>['required','in:resident,tourist,corporate'],'license_number'=>['nullable','string','max:80'],'license_expires_at'=>['nullable','date'],'verification_status'=>['required','in:pending,verified']]);return response()->json(['data'=>RentalCustomer::create($d)],201); }
 public function updateCustomer(Request $r,RentalCustomer $customer) {
  $r->merge(['phone'=>preg_replace('/[^0-9]/','',(string)$r->phone)]);
  $d=$r->validate(['name'=>['required','string','max:120'],'phone'=>['required','regex:/^[+]?[0-9]{8,15}$/',Rule::unique('rental_customers')->where('testing',(bool)$customer->testing)->ignore($customer->id)],'email'=>['nullable','email','max:180'],'nationality'=>['nullable','string','max:80'],'type'=>['required','in:resident,tourist,corporate'],'license_number'=>['nullable','required_if:verification_status,verified','string','max:80'],'license_expires_at'=>['nullable','required_if:verification_status,verified','date'],'verification_status'=>['required','in:pending,verified']]);
  $customer->update($d);return response()->json(['data'=>$customer]);
 }
 public function updateStatus(Request $r,CarRental $rental) {
  $d=$r->validate(['status'=>['required','in:confirmed,active,cancelled']]);
  app(\App\Services\RentalHoldService::class)->expireDue();
  return DB::transaction(function()use($rental,$d){
   RentalVehicle::whereKey($rental->rental_vehicle_id)->lockForUpdate()->firstOrFail();$rental->refresh();
   abort_if($rental->status==='requested' && $rental->hold_expires_at && $rental->hold_expires_at->lte(now()),422,'This hold has expired. Create a new request after checking availability.');
   $allowed=['requested'=>['confirmed','cancelled'],'confirmed'=>['active','cancelled'],'active'=>['completed'],'completed'=>[],'cancelled'=>[]];
   abort_unless(in_array($d['status'],$allowed[$rental->status]??[]),422,'Invalid rental status transition.');
   if(in_array($d['status'],['confirmed','active'])) {
    abort_if($rental->location_review_required,422,'Review and resolve the vehicle location before proceeding.');
    abort_unless(in_array($rental->vehicle->status,['available','catalog'],true),422,'Vehicle is not in service.');
    abort_unless(!$rental->vehicle->maintenanceBlocks()->whereDate('start_date','<',$rental->return_date->toDateString())->whereDate('end_date','>',$rental->pickup_date->toDateString())->exists(),422,'Vehicle has a conflicting maintenance block.');
    abort_unless(!$rental->vehicle->replacementProposals()->blockingBetween($rental->pickup_date->toDateString(),$rental->return_date->toDateString())->exists(),422,'Vehicle has a conflicting replacement reservation.');
    abort_unless(!CarRental::where('rental_vehicle_id',$rental->rental_vehicle_id)->where('id','!=',$rental->id)->whereIn('status',RentalService::BLOCKING)->where('pickup_date','<',$rental->return_date->toDateString())->where('return_date','>',$rental->pickup_date->toDateString())->exists(),422,'Vehicle has a conflicting rental.');
    if($d['status']==='active')abort_unless($rental->customer->verification_status==='verified' && $rental->customer->license_number && $rental->customer->license_expires_at?->gte($rental->return_date),422,'Verify the customer and a driving license valid through the return date before vehicle handover.');
   }
   $rental->update($d);if(in_array($rental->status,['confirmed','cancelled'],true))app(\App\Services\MaestroNotificationService::class)->queueBookingEmail($rental,$rental->status==='confirmed'?'booking_confirmed':'booking_cancelled');if($rental->maestro_customer_account_id&&in_array($rental->status,['confirmed','cancelled'],true))DB::table('maestro_account_notifications')->insert(['public_id'=>(string)\Illuminate\Support\Str::ulid(),'maestro_customer_account_id'=>$rental->maestro_customer_account_id,'type'=>'booking','reference'=>$rental->reference,'status'=>$rental->status,'created_at'=>now(),'updated_at'=>now()]);return response()->json(['data'=>$rental->load('vehicle','customer')]);
  });
 }
 public function sendConfirmationEmail(Request $r,CarRental $rental){return DB::transaction(function()use($r,$rental){$rental=CarRental::whereKey($rental->id)->lockForUpdate()->firstOrFail();abort_unless(in_array($rental->status,['confirmed','active'],true),422,'Confirm the booking before sending a confirmation email.');$existing=DB::table('maestro_booking_email_deliveries')->where('car_rental_id',$rental->id)->where('event','booking_confirmed')->exists();abort_if($existing,422,'A confirmation email has already been queued. Check delivery history.');abort_unless(app(\App\Services\MaestroNotificationService::class)->queueBookingEmail($rental,'booking_confirmed'),422,'Email is disabled, the customer has opted out, the booking is in testing mode, or no email address is available.');DB::table('audit_logs')->insert(['actor_id'=>$r->user()->id,'organization_id'=>$r->attributes->get('organization')->id,'action'=>'rental.confirmation_email.queued','resource_type'=>'car_rental','resource_id'=>$rental->public_id,'created_at'=>now()]);return response()->json(['data'=>['status'=>'queued']],202);});}
 public function recordReturn(Request $request,CarRental $rental) {
  $data=$request->validate(['actual_return_branch_id'=>['required','string','size:26',Rule::exists('rental_locations','public_id')->where('active',true)],'odometer'=>['required','integer','min:0','max:4294967295'],'fuel_percent'=>['required','integer','between:0,100'],'damage_reported'=>['required','boolean'],'damage_details'=>['nullable','required_if:damage_reported,true','string','max:2000'],'safe_to_rent'=>['required','boolean'],'notes'=>['nullable','string','max:2000']]);
  return DB::transaction(function()use($rental,$request,$data){
   $vehicle=RentalVehicle::whereKey($rental->rental_vehicle_id)->lockForUpdate()->firstOrFail();
   $rental->refresh();
   abort_unless($rental->status==='active',422,'Only an active rental can be returned.');
   $branch=RentalLocation::where('public_id',$data['actual_return_branch_id'])->where('active',true)->lockForUpdate()->first();
   if(!$branch) throw \Illuminate\Validation\ValidationException::withMessages(['actual_return_branch_id'=>'This branch is no longer active.']);
   if((int)$data['odometer'] < (int)$vehicle->odometer) throw \Illuminate\Validation\ValidationException::withMessages(['odometer'=>'Return odometer cannot be lower than the vehicle’s recorded odometer.']);
   $previousBranch=$vehicle->branch;$previousStatus=$vehicle->status;
   $upcoming=0;
   if($previousBranch!==$branch->name) $upcoming=CarRental::where('rental_vehicle_id',$vehicle->id)->where('id','!=',$rental->id)->whereIn('status',RentalService::BLOCKING)->whereDate('return_date','>',now()->toDateString())->update(['location_review_required'=>true]);
   $inspection=['fuel_percent'=>(int)$data['fuel_percent'],'damage_reported'=>(bool)$data['damage_reported'],'damage_details'=>$data['damage_details']??null,'safe_to_rent'=>(bool)$data['safe_to_rent']];
   $rental->update(['status'=>'completed','actual_return_branch_id'=>$branch->id,'returned_at'=>now(),'return_odometer'=>$data['odometer'],'return_notes'=>$data['notes']??null,'return_inspection'=>$inspection]);
   if($inspection['damage_reported']) \App\Models\RentalDamageCase::create(['car_rental_id'=>$rental->id,'description'=>$inspection['damage_details'],'status'=>'open','reported_by'=>$request->user()->id]);
   $vehicle->update(['branch'=>$branch->name,'odometer'=>$data['odometer'],'status'=>$inspection['safe_to_rent'] ? $previousStatus : 'maintenance']);
   $affected=$inspection['safe_to_rent'] ? 0 : CarRental::where('rental_vehicle_id',$vehicle->id)->where('id','!=',$rental->id)->whereIn('status',RentalService::BLOCKING)->whereDate('return_date','>',now()->toDateString())->count();
   DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>'rental.return.recorded','resource_type'=>'car_rental','resource_id'=>$rental->public_id,'before'=>json_encode(['branch'=>$previousBranch,'vehicle_status'=>$previousStatus]),'after'=>json_encode(['branch'=>$branch->name,'odometer'=>(int)$data['odometer'],'vehicle_status'=>$vehicle->status,'inspection'=>$inspection,'upcoming_rentals'=>$upcoming]),'request_id'=>$request->header('X-Request-ID'),'ip_address'=>$request->ip(),'created_at'=>now()]);
   return response()->json(['data'=>$rental->load('vehicle','customer'),'meta'=>['upcoming_rentals_to_review'=>$upcoming,'unavailable_vehicle_bookings'=>$affected]]);
  });
 }
 public function resolveLocationReview(Request $request,CarRental $rental) {
  $data=$request->validate(['notes'=>['required','string','min:5','max:1000']]);
  return DB::transaction(function()use($request,$rental,$data){
   RentalVehicle::whereKey($rental->rental_vehicle_id)->lockForUpdate()->firstOrFail();$rental->refresh();
   abort_unless($rental->location_review_required,422,'This booking does not require a location review.');
   $rental->update(['location_review_required'=>false]);
   DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>'rental.location_review.resolved','resource_type'=>'car_rental','resource_id'=>$rental->public_id,'after'=>json_encode(['notes'=>$data['notes']]),'request_id'=>$request->header('X-Request-ID'),'ip_address'=>$request->ip(),'created_at'=>now()]);
   return response()->json(['data'=>$rental]);
  });
 }
 public function maintenanceIndex(RentalVehicle $vehicle) { return response()->json(['data'=>$vehicle->maintenanceBlocks()->orderBy('start_date')->get(['public_id','start_date','end_date','reason'])]); }
 public function maintenanceStore(Request $request,RentalVehicle $vehicle) {
  $data=$request->validate(['start_date'=>['required','date_format:Y-m-d'],'end_date'=>['required','date_format:Y-m-d','after:start_date'],'reason'=>['required','string','max:255']]);
  return DB::transaction(function()use($vehicle,$data){
   $v=RentalVehicle::whereKey($vehicle->id)->lockForUpdate()->firstOrFail();
   app(\App\Services\RentalHoldService::class)->expireForLockedVehicle($v->id);
   if($v->rentals()->whereIn('status',RentalService::BLOCKING)->where('pickup_date','<',$data['end_date'])->where('return_date','>',$data['start_date'])->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['start_date'=>'Maintenance overlaps an existing rental.']);
   if($v->replacementProposals()->blockingBetween($data['start_date'],$data['end_date'])->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['start_date'=>'Maintenance overlaps a replacement reservation.']);
   if($v->maintenanceBlocks()->whereDate('start_date','<',$data['end_date'])->whereDate('end_date','>',$data['start_date'])->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['start_date'=>'Maintenance overlaps an existing block.']);
   $block=$v->maintenanceBlocks()->create($data);return response()->json(['data'=>$block->only(['public_id','start_date','end_date','reason'])],201);
  });
 }
 public function maintenanceDestroy(RentalVehicle $vehicle,RentalMaintenanceBlock $block) {
  abort_unless($block->rental_vehicle_id===$vehicle->id,404);
  DB::transaction(function()use($vehicle,$block){RentalVehicle::whereKey($vehicle->id)->lockForUpdate()->firstOrFail();$block->delete();});return response()->noContent();
 }
 public function supportAvailability(Request $r, RentalVehicle $vehicle) {
  $this->integration($r);$d=$r->validate(['start'=>['required','date_format:Y-m-d'],'end'=>['required','date_format:Y-m-d','after:start']]);
  app(\App\Services\RentalHoldService::class)->expireDue();
  $start=\Carbon\CarbonImmutable::parse($d['start']);$end=\Carbon\CarbonImmutable::parse($d['end']);abort_if($start->diffInDays($end)>93,422,'Date range is too large.');
  $blocked=$vehicle->rentals()->whereIn('status',RentalService::BLOCKING)->where('pickup_date','<',$d['end'])->where('return_date','>',$d['start'])->get(['pickup_date','return_date'])->map(fn($r)=>['start'=>$r->pickup_date->toDateString(),'end'=>$r->return_date->toDateString()]);
  $maintenance=$vehicle->maintenanceBlocks()->whereDate('start_date','<',$d['end'])->whereDate('end_date','>',$d['start'])->get(['start_date','end_date'])->map(fn($m)=>['start'=>$m->start_date->toDateString(),'end'=>$m->end_date->toDateString()]);
  $replacements=$vehicle->replacementProposals()->blockingBetween($d['start'],$d['end'])->get(['start_date','end_date','status'])->map(fn($p)=>['start'=>$p->start_date->toDateString(),'end'=>$p->status==='active'?$d['end']:$p->end_date->toDateString()]);
  $blocked=$blocked->concat($maintenance)->concat($replacements)->values();
  return response()->json(['data'=>['vehicle_id'=>$vehicle->public_id,'in_service'=>$vehicle->status==='available','blocked'=>$blocked],'meta'=>['return_date_exclusive'=>true]]);
 }
 public function supportRequest(Request $r,RentalService $service) { $this->integration($r);return $this->agentRequest($r,$service); }
 public function supportVehicles(Request $r) { $this->integration($r);return $this->vehicles($r); }
 public function supportCustomer(Request $r) {
  $this->integration($r);$r->validate(['phone'=>['required','string','max:40']]);$phone=preg_replace('/[^0-9]/','',$r->phone);
  $c=RentalCustomer::where('testing',false)->where(fn($q)=>$q->where('phone',$phone)->orWhere('phone','+'.$phone))->first();
  return response()->json(['data'=>$c?['name'=>$c->name,'type'=>$c->type,'verification_status'=>$c->verification_status,'documents'=>DB::table('rental_customer_documents')->where('rental_customer_id',$c->id)->orderByDesc('id')->get(['public_id','name','mime','size','created_at']),'rentals'=>$c->rentals()->with('vehicle')->latest()->get()->map(fn($b)=>['reference'=>$b->reference,'vehicle'=>$b->vehicle->name,'pickup_date'=>$b->pickup_date->toDateString(),'return_date'=>$b->return_date->toDateString(),'status'=>$b->status,'total_amount'=>$b->total_amount,'payment_status'=>$b->payment_status])]:null]);
 }
 private function integration(Request $r):void { $token=(string)config('services.support.integration_token');abort_unless($token!=='' && hash_equals($token,(string)$r->header('X-Support-Integration-Token')),401); }
}
