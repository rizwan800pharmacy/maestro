<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\{RentalSupportRequest,RentalReplacementProposal,RentalVehicle};
use App\Services\{RentalHoldService,RentalService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RentalReplacementProposalController extends Controller {
 public function index(RentalSupportRequest $supportRequest){
  $items=RentalReplacementProposal::with('vehicle:id,public_id,name,branch')->where('rental_support_request_id',$supportRequest->id)->latest()->get();
  return response()->json(['data'=>$items->map(fn($item)=>['public_id'=>$item->public_id,'status'=>$item->status,'start_date'=>$item->start_date->toDateString(),'end_date'=>$item->end_date->toDateString(),'notes'=>$item->notes,'vehicle'=>$item->vehicle->only(['public_id','name','branch']),'handed_over_at'=>$item->handed_over_at,'returned_at'=>$item->returned_at,'return_odometer'=>$item->return_odometer,'created_at'=>$item->created_at])]);
 }
 public function handover(Request $request,RentalSupportRequest $supportRequest,string $proposal){
  $d=$request->validate(['odometer'=>['required','integer','min:0','max:4294967295'],'fuel_percent'=>['required','integer','between:0,100'],'notes'=>['nullable','string','max:2000']]);
  return DB::transaction(function()use($request,$supportRequest,$proposal,$d){
   $item=RentalSupportRequest::whereKey($supportRequest->id)->lockForUpdate()->firstOrFail();$p=RentalReplacementProposal::where('rental_support_request_id',$item->id)->where('public_id',$proposal)->lockForUpdate()->firstOrFail();
   abort_unless($p->status==='reserved' && $item->car_rental_id===$p->car_rental_id && !in_array($item->status,['resolved','closed'],true),422,'Only an open, linked replacement reservation can be handed over.');
   $vehicle=RentalVehicle::whereKey($p->rental_vehicle_id)->lockForUpdate()->firstOrFail();
   app(RentalHoldService::class)->expireForLockedVehicle($vehicle->id);
   $today=now()->toDateString();abort_unless($today >= $p->start_date->toDateString() && $today < $p->end_date->toDateString(),422,'Handover must be within the reserved dates.');
   abort_unless($vehicle->status==='available',422,'Vehicle is not in service.');
   if((int)$d['odometer'] < (int)$vehicle->odometer)throw ValidationException::withMessages(['odometer'=>'Odometer cannot be lower than the recorded vehicle mileage.']);
   $start=$p->start_date->toDateString();
   if($vehicle->rentals()->whereIn('status',RentalService::BLOCKING)->where('return_date','>',$start)->exists()||$vehicle->maintenanceBlocks()->where('end_date','>',$start)->exists()||$vehicle->replacementProposals()->where('id','!=',$p->id)->blockingBetween($start,'9999-12-31')->exists())throw ValidationException::withMessages(['vehicle_id'=>'Future allocations must be resolved before handover; the vehicle must remain blocked until its actual return.']);
   $p->update(['status'=>'active','handed_over_at'=>now(),'handover_odometer'=>$d['odometer'],'handover_fuel_percent'=>$d['fuel_percent'],'handover_notes'=>$d['notes']??null]);$vehicle->update(['odometer'=>$d['odometer']]);$this->audit($request,$item,$p,'rental.replacement.handed_over');
   return response()->json(['data'=>['public_id'=>$p->public_id,'status'=>'active']]);
  });
 }
 public function recordReturn(Request $request,RentalSupportRequest $supportRequest,string $proposal){
  $d=$request->validate(['actual_return_branch_id'=>['required','string','size:26',\Illuminate\Validation\Rule::exists('rental_locations','public_id')->where('active',true)],'odometer'=>['required','integer','min:0','max:4294967295'],'fuel_percent'=>['required','integer','between:0,100'],'safe_to_rent'=>['required','boolean'],'notes'=>['nullable','string','max:2000']]);
  return DB::transaction(function()use($request,$supportRequest,$proposal,$d){
   $item=RentalSupportRequest::whereKey($supportRequest->id)->lockForUpdate()->firstOrFail();$p=RentalReplacementProposal::where('rental_support_request_id',$item->id)->where('public_id',$proposal)->lockForUpdate()->firstOrFail();abort_unless($p->status==='active',422,'Only a handed-over replacement can be returned.');
   $vehicle=RentalVehicle::whereKey($p->rental_vehicle_id)->lockForUpdate()->firstOrFail();$branch=\App\Models\RentalLocation::where('public_id',$d['actual_return_branch_id'])->where('active',true)->lockForUpdate()->first();abort_unless($branch,422,'Return branch is not active.');
   if((int)$d['odometer']<(int)$vehicle->odometer)throw ValidationException::withMessages(['odometer'=>'Odometer cannot be lower than the recorded vehicle mileage.']);
   $p->update(['status'=>'returned','returned_at'=>now(),'return_odometer'=>$d['odometer'],'return_fuel_percent'=>$d['fuel_percent'],'return_notes'=>$d['notes']??null,'return_safe'=>$d['safe_to_rent'],'actual_return_branch_id'=>$branch->id]);
   $vehicle->update(['branch'=>$branch->name,'odometer'=>$d['odometer'],'status'=>$d['safe_to_rent']?$vehicle->status:'maintenance']);$this->audit($request,$item,$p,'rental.replacement.returned');
   return response()->json(['data'=>['public_id'=>$p->public_id,'status'=>'returned']]);
  });
 }
 public function store(Request $request,RentalSupportRequest $supportRequest){
  $data=$request->validate(['vehicle_id'=>['required','exists:rental_vehicles,public_id'],'start_date'=>['required','date_format:Y-m-d','after_or_equal:today'],'end_date'=>['required','date_format:Y-m-d','after:start_date'],'notes'=>['nullable','string','max:2000']]);
  return DB::transaction(function()use($request,$supportRequest,$data){
   $item=RentalSupportRequest::whereKey($supportRequest->id)->lockForUpdate()->firstOrFail();
   if(!in_array($item->type,['replacement','accident','breakdown','service'],true)||!$item->car_rental_id)throw ValidationException::withMessages(['vehicle_id'=>'Link an eligible support request to a verified rental first.']);
   if(in_array($item->status,['resolved','closed'],true))throw ValidationException::withMessages(['vehicle_id'=>'Reopen the support request before proposing a vehicle.']);
   if(RentalReplacementProposal::where('rental_support_request_id',$item->id)->whereIn('status',['proposed','reserved','active'])->exists())throw ValidationException::withMessages(['vehicle_id'=>'Cancel the existing proposal or reservation before proposing another vehicle.']);
   $rental=$item->rental()->firstOrFail();
   if($rental->status!=='active')throw ValidationException::withMessages(['vehicle_id'=>'A replacement proposal requires an active rental.']);
   $vehicle=RentalVehicle::where('public_id',$data['vehicle_id'])->lockForUpdate()->firstOrFail();
   if($vehicle->id===$rental->rental_vehicle_id)throw ValidationException::withMessages(['vehicle_id'=>'Choose a different vehicle.']);
   app(RentalHoldService::class)->expireForLockedVehicle($vehicle->id);
   if($vehicle->status!=='available'||$vehicle->replacementProposals()->blockingBetween($data['start_date'],$data['end_date'])->exists()||$vehicle->rentals()->whereIn('status',RentalService::BLOCKING)->where('pickup_date','<',$data['end_date'])->where('return_date','>',$data['start_date'])->exists()||$vehicle->maintenanceBlocks()->where('start_date','<',$data['end_date'])->where('end_date','>',$data['start_date'])->exists())throw ValidationException::withMessages(['vehicle_id'=>'This vehicle is unavailable for the selected dates.']);
   $proposal=RentalReplacementProposal::create(['rental_support_request_id'=>$item->id,'car_rental_id'=>$rental->id,'rental_vehicle_id'=>$vehicle->id,'start_date'=>$data['start_date'],'end_date'=>$data['end_date'],'notes'=>$data['notes']??null,'created_by'=>$request->user()->id]);
   $this->audit($request,$item,$proposal,'rental.replacement.proposed');
   return response()->json(['data'=>['public_id'=>$proposal->public_id,'status'=>'proposed','message'=>'Proposal only; no vehicle has been reserved.']],201);
  });
 }
 public function reserve(Request $request,RentalSupportRequest $supportRequest,string $proposal){
  $request->validate(['approved'=>['accepted'],'approval_notes'=>['required','string','min:5','max:1000']]);
  return DB::transaction(function()use($request,$supportRequest,$proposal){
   $item=RentalSupportRequest::whereKey($supportRequest->id)->lockForUpdate()->firstOrFail();$p=RentalReplacementProposal::where('rental_support_request_id',$item->id)->where('public_id',$proposal)->lockForUpdate()->firstOrFail();
   abort_unless($p->status==='proposed' && !in_array($item->status,['resolved','closed'],true) && $item->car_rental_id===$p->car_rental_id,422,'This proposal cannot be reserved.');
   $rental=$item->rental()->firstOrFail();
   $locked=RentalVehicle::whereIn('id',[$rental->rental_vehicle_id,$p->rental_vehicle_id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
   $rental->refresh();abort_unless($rental->status==='active',422,'The original rental must be active.');
   $vehicle=$locked->get($p->rental_vehicle_id);abort_unless($vehicle,404);app(RentalHoldService::class)->expireForLockedVehicle($vehicle->id);
   $start=$p->start_date->toDateString();$end=$p->end_date->toDateString();
   abort_if($start<now()->toDateString(),422,'The proposal start date has passed. Create a new proposal.');
   if($vehicle->status!=='available'||$vehicle->rentals()->whereIn('status',RentalService::BLOCKING)->where('pickup_date','<',$end)->where('return_date','>',$start)->exists()||$vehicle->maintenanceBlocks()->where('start_date','<',$end)->where('end_date','>',$start)->exists()||$vehicle->replacementProposals()->blockingBetween($start,$end)->exists())throw ValidationException::withMessages(['vehicle_id'=>'This vehicle is no longer available for the selected dates.']);
   $p->update(['status'=>'reserved']);$this->audit($request,$item,$p,'rental.replacement.reserved',$request->input('approval_notes'));
   return response()->json(['data'=>['public_id'=>$p->public_id,'status'=>'reserved','message'=>'Vehicle reserved; handover and original vehicle return are still required.']]);
  });
 }
 public function cancel(Request $request,RentalSupportRequest $supportRequest,string $proposal){
  return DB::transaction(function()use($request,$supportRequest,$proposal){
   $item=RentalSupportRequest::whereKey($supportRequest->id)->lockForUpdate()->firstOrFail();$p=RentalReplacementProposal::where('rental_support_request_id',$item->id)->where('public_id',$proposal)->lockForUpdate()->firstOrFail();
   abort_unless(in_array($p->status,['proposed','reserved'],true),422,'Only a proposal or reservation can be cancelled; record the vehicle return if handed over.');$p->update(['status'=>'cancelled']);$this->audit($request,$item,$p,'rental.replacement.proposal_cancelled');return response()->json(['data'=>['public_id'=>$p->public_id,'status'=>$p->status]]);
  });
 }
 private function audit(Request $request,RentalSupportRequest $item,RentalReplacementProposal $proposal,string $action,?string $approvalNotes=null):void{
  DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>$action,'resource_type'=>'rental_support_request','resource_id'=>$item->public_id,'after'=>json_encode(['proposal_id'=>$proposal->public_id,'vehicle_id'=>$proposal->rental_vehicle_id,'start_date'=>$proposal->start_date->toDateString(),'end_date'=>$proposal->end_date->toDateString(),'approval_notes'=>$approvalNotes]),'request_id'=>$request->header('X-Request-ID'),'ip_address'=>$request->ip(),'created_at'=>now()]);
 }
}
