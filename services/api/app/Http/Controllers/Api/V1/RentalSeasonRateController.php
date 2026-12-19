<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\{RentalSeasonRate,RentalVehicle};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class RentalSeasonRateController extends Controller {
 public function index(RentalVehicle $vehicle){return response()->json(['data'=>RentalSeasonRate::where('rental_vehicle_id',$vehicle->id)->orderByDesc('start_date')->get(['public_id','name','start_date','end_date','daily_rate','active'])]);}
 public function store(Request $request,RentalVehicle $vehicle){
  $d=$request->validate(['name'=>['required','string','max:100'],'start_date'=>['required','date_format:Y-m-d'],'end_date'=>['required','date_format:Y-m-d','after:start_date'],'daily_rate'=>['required','numeric','decimal:0,2','min:0.01','max:99999999.99']]);
  return DB::transaction(function()use($request,$vehicle,$d){$v=RentalVehicle::whereKey($vehicle->id)->lockForUpdate()->firstOrFail();
   if(RentalSeasonRate::where('rental_vehicle_id',$v->id)->where('active',true)->where('start_date','<',$d['end_date'])->where('end_date','>',$d['start_date'])->exists())throw ValidationException::withMessages(['start_date'=>'Seasonal dates overlap an existing active rate.']);
   $rate=RentalSeasonRate::create([...$d,'rental_vehicle_id'=>$v->id]);$this->audit($request,$rate,'rental.season_rate.created');return response()->json(['data'=>$rate->only(['public_id','name','start_date','end_date','daily_rate','active'])],201);
  });
 }
 public function update(Request $request,RentalVehicle $vehicle,RentalSeasonRate $seasonRate){
  $d=$request->validate(['active'=>['required','boolean']]);abort_unless($seasonRate->rental_vehicle_id===$vehicle->id,404);
  return DB::transaction(function()use($request,$vehicle,$seasonRate,$d){RentalVehicle::whereKey($vehicle->id)->lockForUpdate()->firstOrFail();$rate=RentalSeasonRate::whereKey($seasonRate->id)->firstOrFail();
   if($d['active']&&RentalSeasonRate::where('rental_vehicle_id',$vehicle->id)->where('id','!=',$rate->id)->where('active',true)->where('start_date','<',$rate->end_date->toDateString())->where('end_date','>',$rate->start_date->toDateString())->exists())throw ValidationException::withMessages(['active'=>'Seasonal dates overlap an existing active rate.']);
   $rate->update($d);$this->audit($request,$rate,'rental.season_rate.updated');return response()->json(['data'=>$rate->only(['public_id','name','start_date','end_date','daily_rate','active'])]);
  });
 }
 private function audit(Request $request,RentalSeasonRate $rate,string $action):void{DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>$action,'resource_type'=>'rental_season_rate','resource_id'=>$rate->public_id,'after'=>json_encode(['vehicle_id'=>$rate->rental_vehicle_id,'name'=>$rate->name,'start_date'=>$rate->start_date->toDateString(),'end_date'=>$rate->end_date->toDateString(),'daily_rate'=>$rate->daily_rate,'active'=>$rate->active]),'request_id'=>$request->header('X-Request-ID'),'ip_address'=>$request->ip(),'created_at'=>now()]);}
}
