<?php
namespace App\Services;
use App\Models\RentalVehicle;
use App\Models\RentalCustomer;
use App\Models\CarRental;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class RentalService {
 const BLOCKING = ['requested','confirmed','active'];
 public function autoAlternativeEnabled(?RentalVehicle $vehicle=null):bool {if($vehicle&&$vehicle->automatic_alternative_requests!==null)return (bool)$vehicle->automatic_alternative_requests;return (bool)(\App\Models\PlatformSetting::where('group','rental')->where('key','unavailable_requests')->first()?->value['automatic']??false);}
 public function vatEnabled():bool {return (bool)(\App\Models\PlatformSetting::where('group','rental')->where('key','vat')->first()?->value['enabled']??true);}
 public function quoteFingerprint(RentalVehicle $vehicle,array $data,array $quote):string {
  $payload=['vehicle'=>$vehicle->public_id,'pickup'=>$data['pickup_date'],'return'=>$data['return_date'],'period'=>$data['rate_period']??'daily','pickup_location'=>$data['pickup_location']??($vehicle->branch.' branch'),'return_branch_id'=>$data['return_branch_id']??null,'coupon_code'=>$data['coupon_code']??null,'sales_channel'=>$data['sales_channel']??'website','app_platform'=>$data['app_platform']??null,'quote'=>$quote];
  return hash_hmac('sha256',json_encode($payload,JSON_THROW_ON_ERROR|JSON_PRESERVE_ZERO_FRACTION),(string)config('app.key'));
 }
 public function quote(RentalVehicle $vehicle, array $data, ?\App\Models\RentalCoupon $lockedCoupon=null): array {
  $start=CarbonImmutable::parse($data['pickup_date'])->startOfDay();$end=CarbonImmutable::parse($data['return_date'])->startOfDay();
  $days = (int) $start->diffInDays($end);
  $minimum=(int)($vehicle->minimum_rental_days??1);if($days<$minimum)throw ValidationException::withMessages(['pickup_date'=>"This vehicle requires a minimum rental of $minimum day(s)."]);
  $period = $data['rate_period'] ?? 'daily';
  $units = $period === 'monthly' ? (int) ceil($days/30) : ($period === 'weekly' ? (int) ceil($days/7) : $days);
  $rate = (float) $vehicle->{$period.'_rate'};$segments=[];$subtotalCents=0;
  if($period==='daily'){
   $seasons=\App\Models\RentalSeasonRate::where('rental_vehicle_id',$vehicle->id)->where('active',true)->where('start_date','<',$end->toDateString())->where('end_date','>',$start->toDateString())->orderBy('start_date')->get();
   $cursor=$start;
   $append=function($from,$to,$dailyRate,$name)use(&$segments,&$subtotalCents){$count=(int)$from->diffInDays($to);if(!$count)return;$cents=(int)round(((float)$dailyRate)*100);$subtotalCents+=$cents*$count;$segments[]=['start'=>$from->toDateString(),'end'=>$to->toDateString(),'days'=>$count,'daily_rate'=>$cents/100,'subtotal'=>$cents*$count/100,'label'=>$name];};
   foreach($seasons as $season){$seasonStart=CarbonImmutable::parse($season->start_date)->startOfDay();$seasonEnd=CarbonImmutable::parse($season->end_date)->startOfDay();$from=$seasonStart->greaterThan($start)?$seasonStart:$start;$to=$seasonEnd->lessThan($end)?$seasonEnd:$end;if($from->greaterThan($cursor))$append($cursor,$from,$vehicle->daily_rate,'base');$append($from,$to,$season->daily_rate,$season->name);$cursor=$to;}
   if($cursor->lessThan($end))$append($cursor,$end,$vehicle->daily_rate,'base');
  }else{$subtotalCents=(int)round($rate*100)*$units;}
  $tier=$period==='daily'?\App\Models\RentalDurationDiscount::where('rental_vehicle_id',$vehicle->id)->where('active',true)->where('minimum_days','<=',$days)->orderByDesc('minimum_days')->first():null;
  $channel=$data['sales_channel']??'website';$platform=$data['app_platform']??($channel==='website'?'web':null);
  $eligible=function($rule)use($channel,$platform,$data){if(!empty($rule->sales_channels)&&!in_array($channel,$rule->sales_channels,true))return false;if(!empty($rule->app_platforms)&&!in_array($platform,$rule->app_platforms,true))return false;if($rule->new_customer_days||!empty($rule->signup_channels)){$account=!empty($data['maestro_customer_account_id'])?\App\Models\MaestroCustomerAccount::find($data['maestro_customer_account_id']):null;if(!$account)return false;if(!empty($rule->signup_channels)){ $signup=DB::table('maestro_customer_auth_events')->where('maestro_customer_account_id',$account->id)->where('event','signup')->orderBy('id')->value('sales_channel');if(!$signup||!in_array($signup,$rule->signup_channels,true))return false;}if($rule->new_customer_days){if(!$account->created_at||$account->created_at->lt(now()->subDays((int)$rule->new_customer_days)))return false;if(CarRental::where('maestro_customer_account_id',$account->id)->whereNotIn('status',['cancelled','expired'])->exists())return false;}}return true;};
  $promotion=null;
  if($period==='daily'){
   $candidates=\App\Models\RentalPromotion::where('active',true)->where('start_date','<=',$start->toDateString())->where('end_date','>=',$end->toDateString())->where('minimum_days','<=',$days)->get()->filter(fn($p)=>$eligible($p)&&match($p->scope){'all'=>true,'category'=>$p->scope_value===$vehicle->category,'brand'=>mb_strtolower($p->scope_value)===mb_strtolower($vehicle->brand),'model'=>mb_strtolower($p->scope_value)===mb_strtolower($vehicle->name),'vehicle'=>$p->scope_value===$vehicle->public_id,default=>false});
   $promotion=$candidates->sort(function($a,$b){$rank=['vehicle'=>5,'model'=>4,'brand'=>3,'category'=>2,'all'=>1];return ($rank[$b->scope]<=>$rank[$a->scope])?:($b->priority<=>$a->priority)?:((float)$b->percentage<=>(float)$a->percentage)?:($a->id<=>$b->id);})->first();
  }
  $coupon=null;
  if(!empty($data['coupon_code'])){
   if($period!=='daily')throw ValidationException::withMessages(['coupon_code'=>'This coupon applies to daily rates only.']);
   $coupon=$lockedCoupon??\App\Models\RentalCoupon::where('code',$data['coupon_code'])->first();
   if(!$coupon||$coupon->code!==$data['coupon_code']||$coupon->effective_status!=='available'||!$eligible($coupon))throw ValidationException::withMessages(['coupon_code'=>'This coupon is invalid, expired or fully used.']);
   $promotion=null;
  }
  $percent=$coupon?($coupon->discount_type==='fixed'?0:(float)$coupon->percentage):($promotion?(float)$promotion->percentage:($tier?(float)$tier->percentage:0));$basisPoints=(int)round($percent*100);$discountCents=$coupon&&$coupon->discount_type==='fixed'?min($subtotalCents,(int)round((float)$coupon->fixed_amount*100)):intdiv($subtotalCents*$basisPoints+5000,10000);
  $feeCents=0;$feeDetails=null;$pickupName=$data['pickup_location']??null;$originName=$vehicle->branch;if(!$originName && is_string($pickupName) && str_ends_with($pickupName,' branch')){$candidate=substr($pickupName,0,-7);if(\App\Models\RentalLocation::where('name',$candidate)->where('active',true)->exists())$originName=$candidate;}$pickupConfirmation=!empty($pickupName)&&$pickupName!==$originName.' branch';
  $pickupFee=null;
  if($pickupConfirmation){
   $kind=match($data['pickup_location']){'Hotel delivery (confirm with team)'=>'hotel','Airport delivery (confirm with team)'=>'airport',default=>null};
   $settings=\App\Models\PlatformSetting::where('group','rental')->where('key','delivery_fees')->first()?->value??[];
   $delivery=$kind?($settings[$vehicle->branch][$kind]??null):null;
   $waived=$delivery&&($delivery['waive_minimum_days']??null)!==null&&$days>=(int)$delivery['waive_minimum_days'];
   $deliveryCents=$delivery&&!$waived?(int)round((float)$delivery['amount']*100):0;
   $pickupFee=['status'=>$delivery?($waived?'waived':'configured'):'confirmation_required','amount'=>$deliveryCents/100,'original_amount'=>$delivery?(float)$delivery['amount']:null,'waive_minimum_days'=>$delivery['waive_minimum_days']??null];
   $feeCents+=$deliveryCents;
  }
  if(!empty($data['return_branch_id'])){
   $origin=\App\Models\RentalLocation::where('name',$originName)->first();$destination=\App\Models\RentalLocation::where('public_id',$data['return_branch_id'])->where('active',true)->first();
   if(!$destination)throw ValidationException::withMessages(['return_branch_id'=>'The return branch is unavailable.']);
   if(!$origin||$origin->id!==$destination->id){$rule=$origin&&!$pickupConfirmation?\App\Models\RentalLocationFee::where('origin_id',$origin->id)->where('destination_id',$destination->id)->where('active',true)->first():null;$waived=$rule&&$rule->waive_minimum_days!==null&&$days>=$rule->waive_minimum_days;$returnFeeCents=$rule&&!$waived?(int)round((float)$rule->amount*100):0;$feeCents+=$returnFeeCents;$feeDetails=['destination'=>$destination->name,'status'=>$rule?($waived?'waived':'configured'):'confirmation_required','original_amount'=>$rule?(float)$rule->amount:null,'amount'=>$returnFeeCents/100,'waive_minimum_days'=>$rule?->waive_minimum_days];}
  }
  $extras=[];$extrasCents=0;$requested=array_values(array_unique($data['extra_ids']??[]));sort($requested);$configured=collect(\App\Http\Controllers\Api\V1\RentalExtrasController::items())->keyBy('id');foreach($requested as $id){$item=$configured->get($id);if(!$item||!($item['active']??false))throw ValidationException::withMessages(['extra_ids'=>'A selected extra is no longer available.']);$amount=(int)round((float)$item['amount']*100);$quantity=$item['billing']==='day'?$days:1;$line=$amount*$quantity;$extrasCents+=$line;$extras[]=['id'=>$id,'name'=>$item['name'],'name_ar'=>$item['name_ar'],'billing'=>$item['billing'],'rate'=>$amount/100,'quantity'=>$quantity,'total'=>$line/100];}
  $vatEnabled=$this->vatEnabled();$taxCents=$vatEnabled?intdiv(($subtotalCents-$discountCents+$feeCents+$extrasCents)*5+50,100):0;$subtotal=$subtotalCents/100;$tax=$taxCents/100;
  return ['version'=>5,'vat_enabled'=>$vatEnabled,'vat_rate'=>$vatEnabled?5:0,'days'=>$days,'units'=>$units,'rate_period'=>$period,'rate'=>$rate,'subtotal'=>$subtotal,'discount_amount'=>$discountCents/100,'discount_percentage'=>$percent,'discount_minimum_days'=>$coupon?null:($promotion?$promotion->minimum_days:$tier?->minimum_days),'promotion'=>$promotion?['id'=>$promotion->public_id,'name'=>$promotion->name,'scope'=>$promotion->scope]:null,'coupon'=>$coupon?['code'=>$coupon->code,'name'=>$coupon->name,'discount_type'=>$coupon->discount_type]:null,'extras'=>$extras,'extras_amount'=>$extrasCents/100,'location_fee'=>$feeDetails,'pickup_fee'=>$pickupFee,'pickup_fee_status'=>$pickupFee['status']??null,'tax_amount'=>$tax,'total_amount'=>($subtotalCents-$discountCents+$feeCents+$extrasCents+$taxCents)/100,'deposit'=>$vehicle->deposit===null?null:(float)$vehicle->deposit,'currency'=>'AED','segments'=>$segments];
 }
 public function availability(RentalVehicle $vehicle,string $pickup,string $return): array {
  $days=(int)CarbonImmutable::parse($pickup)->diffInDays(CarbonImmutable::parse($return));
  $minimum=(int)($vehicle->minimum_rental_days??1);
  if($days<$minimum)return ['available'=>false,'reason'=>'minimum_duration','minimum_days'=>$minimum];
  if(!in_array($vehicle->status,['available','catalog'],true)||$vehicle->replacementProposals()->blockingBetween($pickup,$return)->exists()||$vehicle->maintenanceBlocks()->whereDate('start_date','<',$return)->whereDate('end_date','>',$pickup)->exists()||$vehicle->rentals()->whereIn('status',self::BLOCKING)->where('pickup_date','<',$return)->where('return_date','>',$pickup)->exists())return ['available'=>false,'reason'=>'unavailable','minimum_days'=>$minimum];
  return ['available'=>true,'reason'=>null,'minimum_days'=>$minimum];
 }
 public function reserve(array $data): CarRental {
  return DB::transaction(function() use($data) {
   $v=RentalVehicle::where('public_id',$data['vehicle_id'])->lockForUpdate()->firstOrFail();
   $returnBranch = null;
   if (!empty($data['return_branch_id'])) {
    $returnBranch=\App\Models\RentalLocation::where('public_id',$data['return_branch_id'])->where('active',true)->lockForUpdate()->first();
    if (!$returnBranch) throw ValidationException::withMessages(['return_branch_id'=>'This return branch is no longer available.']);
   }
   app(RentalHoldService::class)->expireForLockedVehicle($v->id);
   $availability=$this->availability($v,$data['pickup_date'],$data['return_date']);
   if (! $availability['available']) {
    if($availability['reason']==='minimum_duration')throw ValidationException::withMessages(['pickup_date'=>'This vehicle requires a minimum rental of '.(int)$v->minimum_rental_days.' day(s).']);
    throw ValidationException::withMessages(['vehicle_id'=>'This vehicle is unavailable for those dates. Please choose another vehicle or date range.']);
   }
   if(!empty($data['maestro_customer_account_id']))\App\Models\MaestroCustomerAccount::whereKey($data['maestro_customer_account_id'])->lockForUpdate()->firstOrFail();
   $coupon=!empty($data['coupon_code'])?\App\Models\RentalCoupon::where('code',$data['coupon_code'])->lockForUpdate()->first():null;
   $q=$this->quote($v,$data,$coupon);
   if(!empty($data['quote_fingerprint'])&&!hash_equals($this->quoteFingerprint($v,$data,$q),$data['quote_fingerprint']))throw ValidationException::withMessages(['quote_fingerprint'=>'Your estimate has changed. Please review the updated price before submitting.']);
   if($coupon)$coupon->increment('used_count');
   // A public request cannot overwrite an existing customer profile.
   $phone=preg_replace('/[^0-9]/','',$data['phone']);
   $testingAccount=$data['maestro_testing_account_id']??null;
   $customerKey=$testingAccount?['phone'=>$phone,'testing'=>true,'testing_account_id'=>$testingAccount]:['phone'=>$phone,'testing'=>false];
   $c=RentalCustomer::firstOrCreate($customerKey,['name'=>$data['name'],'email'=>$data['email'] ?? null,'type'=>$data['customer_type'] ?? 'resident']);
   $account=!empty($data['maestro_customer_account_id'])?\App\Models\MaestroCustomerAccount::find($data['maestro_customer_account_id']):null;
   $notificationEmail=$data['email']??($account&&$account->channel==='email'?$account->identifier:null);
   $rental = CarRental::create(['reference'=>'MRC-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),'rental_vehicle_id'=>$v->id,'rental_customer_id'=>$c->id,'maestro_customer_account_id'=>$data['maestro_customer_account_id']??null,'notification_email'=>$notificationEmail,'notification_name'=>$data['name'],'notification_locale'=>$account?->preferred_locale??($data['locale']??'en'),'pickup_date'=>$data['pickup_date'],'return_date'=>$data['return_date'],'pickup_location'=>$data['pickup_location'],'return_location'=>$returnBranch ? $returnBranch->name.' branch' : ($data['return_location'] ?? $data['pickup_location']),'return_branch_id'=>$returnBranch?->id,'status'=>'requested','hold_expires_at'=>now()->addMinutes(app(RentalHoldService::class)->durationMinutes()),'source'=>$data['source'] ?? 'website','sales_channel'=>$data['sales_channel']??(($data['source']??'website')==='agent'?'staff':'website'),'app_platform'=>$data['app_platform']??null,'rate_period'=>$q['rate_period'],'rate'=>$q['rate'],'subtotal'=>$q['subtotal'],'tax_amount'=>$q['tax_amount'],'total_amount'=>$q['total_amount'],'deposit'=>$q['deposit'],'price_snapshot'=>$q,'notes'=>$data['notes'] ?? null,'attribution'=>$data['attribution'] ?? null])->load('vehicle','customer');
   if($rental->maestro_customer_account_id)DB::table('maestro_account_notifications')->insert(['public_id'=>(string)Str::ulid(),'maestro_customer_account_id'=>$rental->maestro_customer_account_id,'type'=>'booking','reference'=>$rental->reference,'status'=>'requested','created_at'=>now(),'updated_at'=>now()]);
   if (($data['source'] ?? 'website') === 'website') {
    if(!$c->testing)app(MaestroStaffNotificationService::class)->queue('rental_requested',$rental->reference);
    app(MaestroNotificationService::class)->queueBookingEmail($rental,'booking_requested');
    $form=\App\Models\MarketingForm::where('slug','rental-enquiry')->first();
    if ($form && $version=$form->versions()->where('version',$form->current_version)->first()) {
     \App\Models\CrmLead::create(['integration_key'=>'rental:'.$rental->public_id,'marketing_form_id'=>$form->id,'marketing_form_version_id'=>$version->id,'status'=>'new','name'=>$data['name'],'phone'=>$phone,'email'=>$data['email'] ?? null,'message'=>'Rental request '.$rental->reference.' for '.$v->name.' ('.$data['pickup_date'].' to '.$data['return_date'].')','data'=>['vehicle_id'=>$v->public_id,'vehicle_name'=>$v->name,'rental_reference'=>$rental->reference],'attribution'=>array_merge(['source_channel'=>$data['sales_channel']??'website'],$data['attribution'] ?? []),'consent_text'=>'I agree to be contacted about this rental request.','consented_at'=>now(),'ip_hash'=>hash_hmac('sha256','rental-demo',config('app.key'))]);
    }
   }
   return $rental;
  });
 }
}
