<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\{RentalDurationDiscount,RentalVehicle};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class RentalDurationDiscountController extends Controller {
 public function index(RentalVehicle $vehicle){return response()->json(['data'=>RentalDurationDiscount::where('rental_vehicle_id',$vehicle->id)->orderBy('minimum_days')->get(['public_id','minimum_days','percentage','active'])]);}
 public function store(Request $request,RentalVehicle $vehicle){
  $d=$request->validate(['minimum_days'=>['required','integer','between:2,366'],'percentage'=>['required','numeric','decimal:0,2','between:0.01,100']]);
  return DB::transaction(function()use($request,$vehicle,$d){RentalVehicle::whereKey($vehicle->id)->lockForUpdate()->firstOrFail();if(RentalDurationDiscount::where('rental_vehicle_id',$vehicle->id)->where('minimum_days',$d['minimum_days'])->exists())throw ValidationException::withMessages(['minimum_days'=>'A tier for this duration already exists.']);$item=RentalDurationDiscount::create([...$d,'rental_vehicle_id'=>$vehicle->id]);$this->audit($request,$item,'rental.duration_discount.created');return response()->json(['data'=>$item->only(['public_id','minimum_days','percentage','active'])],201);});
 }
 public function update(Request $request,RentalVehicle $vehicle,RentalDurationDiscount $discount){
  $d=$request->validate(['active'=>['required','boolean']]);abort_unless($discount->rental_vehicle_id===$vehicle->id,404);
  return DB::transaction(function()use($request,$vehicle,$discount,$d){RentalVehicle::whereKey($vehicle->id)->lockForUpdate()->firstOrFail();$item=RentalDurationDiscount::whereKey($discount->id)->firstOrFail();$item->update($d);$this->audit($request,$item,'rental.duration_discount.updated');return response()->json(['data'=>$item->only(['public_id','minimum_days','percentage','active'])]);});
 }
 private function audit(Request $request,RentalDurationDiscount $item,string $action):void{DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>$action,'resource_type'=>'rental_duration_discount','resource_id'=>$item->public_id,'after'=>json_encode(['vehicle_id'=>$item->rental_vehicle_id,'minimum_days'=>$item->minimum_days,'percentage'=>$item->percentage,'active'=>$item->active]),'request_id'=>$request->header('X-Request-ID'),'ip_address'=>$request->ip(),'created_at'=>now()]);}
}
