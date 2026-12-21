<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\{RentalPromotion,RentalVehicle};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class RentalPromotionController extends Controller {
 public function index(){return response()->json(['data'=>RentalPromotion::orderByDesc('id')->get()]);}
 public function targets(){return response()->json(['data'=>RentalVehicle::orderBy('name')->get(['public_id','name','brand','category','status'])]);}
 public function preview(Request $r,\App\Services\RentalService $service){
  if(is_string($r->input('coupon_code')))$r->merge(['coupon_code'=>strtoupper(trim($r->input('coupon_code')))]);
  $d=$r->validate(['sales_channel'=>['sometimes',Rule::in(['website','mobile_app','phone','whatsapp','walk_in','staff'])],'vehicle_id'=>['required','string',Rule::exists('rental_vehicles','public_id')],'pickup_date'=>['required','date_format:Y-m-d'],'return_date'=>['required','date_format:Y-m-d','after:pickup_date'],'coupon_code'=>['nullable','string','max:40','regex:/^[A-Z0-9_-]+$/']]);
  if(\Carbon\CarbonImmutable::parse($d['pickup_date'])->diffInDays(\Carbon\CarbonImmutable::parse($d['return_date']))>366)throw \Illuminate\Validation\ValidationException::withMessages(['return_date'=>'Rental periods cannot exceed 366 days.']);
  $vehicle=RentalVehicle::where('public_id',$d['vehicle_id'])->firstOrFail();$quote=$service->quote($vehicle,[...$d,'rate_period'=>'daily','pickup_location'=>$vehicle->branch.' branch']);
  return response()->json(['data'=>['vehicle'=>['public_id'=>$vehicle->public_id,'name'=>$vehicle->name,'branch'=>$vehicle->branch,'status'=>$vehicle->status],'quote'=>$quote],'meta'=>['availability_checked'=>false,'fees_may_vary'=>true]]);
 }
 private function validated(Request $r):array {$d=$r->validate(['name'=>['required','string','max:120'],'scope'=>['required',Rule::in(['all','category','brand','model','vehicle'])],'scope_value'=>['nullable','string','max:180'],'start_date'=>['required','date_format:Y-m-d'],'end_date'=>['required','date_format:Y-m-d','after:start_date'],'minimum_days'=>['required','integer','between:1,366'],'percentage'=>['required','numeric','decimal:0,2','between:0.01,100'],'priority'=>['required','integer','between:0,1000'],'sales_channels'=>['nullable','array','min:1','max:6'],'sales_channels.*'=>['required','distinct',Rule::in(['website','mobile_app','phone','whatsapp','walk_in','staff'])],'app_platforms'=>['nullable','array','min:1','max:3'],'app_platforms.*'=>['required','distinct',Rule::in(['web','android','ios'])],'new_customer_days'=>['nullable','integer','between:1,3650'],'signup_channels'=>['nullable','array','min:1','max:2'],'signup_channels.*'=>['required','distinct',Rule::in(['website','mobile_app'])]]);
  
  if($d['scope']!=='all'&&empty(trim($d['scope_value']??'')))throw \Illuminate\Validation\ValidationException::withMessages(['scope_value'=>'Choose a target for this scope.']);
  if($d['scope']==='vehicle'&&!RentalVehicle::where('public_id',$d['scope_value'])->exists())throw \Illuminate\Validation\ValidationException::withMessages(['scope_value'=>'Vehicle not found.']);
  if(in_array($d['scope'],['brand','model'],true)&&!RentalVehicle::whereRaw('LOWER('.($d['scope']==='brand'?'brand':'name').') = ?', [mb_strtolower(trim($d['scope_value']))])->exists())throw \Illuminate\Validation\ValidationException::withMessages(['scope_value'=>'Choose a brand or model from the fleet.']);
  if($d['scope']==='category'&&!in_array($d['scope_value'],['Economy','Sedan','SUV','Luxury','Sports','Pickup'],true))throw \Illuminate\Validation\ValidationException::withMessages(['scope_value'=>'Unknown category.']);
  $d['scope_value']=$d['scope']==='all'?null:trim($d['scope_value']);
  return $d;
 }
 public function store(Request $r){$d=$this->validated($r);return DB::transaction(function()use($r,$d){$p=RentalPromotion::create([...$d,'active'=>false]);$this->audit($r,$p,'rental.promotion.created');return response()->json(['data'=>$p],201);});}
 public function edit(Request $r,RentalPromotion $promotion){$d=$this->validated($r);return DB::transaction(function()use($r,$promotion,$d){$p=RentalPromotion::whereKey($promotion->id)->lockForUpdate()->firstOrFail();if($p->active)throw \Illuminate\Validation\ValidationException::withMessages(['active'=>'Deactivate the promotion before editing it.']);$before=$p->only(['name','scope','scope_value','start_date','end_date','minimum_days','percentage','priority','sales_channels','app_platforms','new_customer_days','signup_channels','active']);$p->update($d);$this->audit($r,$p,'rental.promotion.edited',$before);return response()->json(['data'=>$p]);});}
 public function update(Request $r,RentalPromotion $promotion){$d=$r->validate(['active'=>['required','boolean']]);return DB::transaction(function()use($r,$promotion,$d){$p=RentalPromotion::whereKey($promotion->id)->lockForUpdate()->firstOrFail();$p->update($d);$this->audit($r,$p,'rental.promotion.updated');return response()->json(['data'=>$p]);});}
 private function audit(Request $r,RentalPromotion $p,string $action,?array $before=null):void{DB::table('audit_logs')->insert(['actor_id'=>$r->user()->id,'organization_id'=>$r->attributes->get('organization')->id,'action'=>$action,'resource_type'=>'rental_promotion','resource_id'=>$p->public_id,'before'=>$before?json_encode($before):null,'after'=>json_encode($p->only(['name','scope','scope_value','start_date','end_date','minimum_days','percentage','priority','sales_channels','app_platforms','new_customer_days','signup_channels','active'])),'created_at'=>now()]);}
}
