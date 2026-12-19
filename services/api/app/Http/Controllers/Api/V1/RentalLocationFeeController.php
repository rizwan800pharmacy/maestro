<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\{RentalLocation,RentalLocationFee};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class RentalLocationFeeController extends Controller {
 public function index(){return response()->json(['data'=>RentalLocationFee::with(['origin:id,public_id,name','destination:id,public_id,name'])->orderBy('id')->get()->map(fn($f)=>['public_id'=>$f->public_id,'origin'=>$f->origin->only(['public_id','name']),'destination'=>$f->destination->only(['public_id','name']),'amount'=>$f->amount,'waive_minimum_days'=>$f->waive_minimum_days,'active'=>$f->active])]);}
 public function store(Request $request){
  $d=$request->validate(['origin_id'=>['required','string',Rule::exists('rental_locations','public_id')->where('active',true)],'destination_id'=>['required','string','different:origin_id',Rule::exists('rental_locations','public_id')->where('active',true)],'amount'=>['required','numeric','decimal:0,2','between:0,99999999.99'],'waive_minimum_days'=>['nullable','integer','between:1,366']]);
  return DB::transaction(function()use($request,$d){$locations=RentalLocation::whereIn('public_id',[$d['origin_id'],$d['destination_id']])->orderBy('id')->lockForUpdate()->get()->keyBy('public_id');$origin=$locations->get($d['origin_id']);$destination=$locations->get($d['destination_id']);if(!$origin?->active||!$destination?->active)throw ValidationException::withMessages(['origin_id'=>'Both locations must be active.']);if(RentalLocationFee::where('origin_id',$origin->id)->where('destination_id',$destination->id)->exists())throw ValidationException::withMessages(['destination_id'=>'A fee for this route already exists.']);$fee=RentalLocationFee::create(['origin_id'=>$origin->id,'destination_id'=>$destination->id,'amount'=>$d['amount'],'waive_minimum_days'=>$d['waive_minimum_days']??null]);$this->audit($request,$fee,'rental.location_fee.created');return response()->json(['data'=>['public_id'=>$fee->public_id]],201);});
 }
 public function update(Request $request,RentalLocationFee $locationFee){$d=$request->validate(['active'=>['required','boolean']]);return DB::transaction(function()use($request,$locationFee,$d){$fee=RentalLocationFee::whereKey($locationFee->id)->lockForUpdate()->firstOrFail();$fee->update($d);$this->audit($request,$fee,'rental.location_fee.updated');return response()->json(['data'=>['public_id'=>$fee->public_id,'active'=>$fee->active]]);});}
 private function audit(Request $request,RentalLocationFee $fee,string $action):void{DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>$action,'resource_type'=>'rental_location_fee','resource_id'=>$fee->public_id,'after'=>json_encode(['origin_id'=>$fee->origin_id,'destination_id'=>$fee->destination_id,'amount'=>$fee->amount,'waive_minimum_days'=>$fee->waive_minimum_days,'active'=>$fee->active]),'request_id'=>$request->header('X-Request-ID'),'ip_address'=>$request->ip(),'created_at'=>now()]);}
}
