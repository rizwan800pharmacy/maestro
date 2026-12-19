<?php
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\RentalDamageCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RentalDamageCaseController extends Controller {
 public function index() {
  $cases=RentalDamageCase::with(['rental:id,public_id,reference,rental_vehicle_id,actual_return_branch_id,returned_at','rental.vehicle:id,public_id,name,reference,branch,status','rental.actualReturnBranch:id,name'])->latest()->limit(200)->get();
  return response()->json(['data'=>$cases->map(fn($case)=>['public_id'=>$case->public_id,'status'=>$case->status,'description'=>$case->description,'resolution'=>$case->resolution,'created_at'=>$case->created_at,'resolved_at'=>$case->resolved_at,'rental'=>['public_id'=>$case->rental->public_id,'reference'=>$case->rental->reference],'vehicle'=>$case->rental->vehicle->only(['public_id','name','reference','branch','status']),'return_branch'=>$case->rental->actualReturnBranch?->name])]);
 }
 public function update(Request $request,RentalDamageCase $damageCase) {
  $data=$request->validate(['status'=>['required',Rule::in(['in_review','resolved'])],'resolution'=>['nullable','string','max:2000',Rule::requiredIf($request->input('status')==='resolved')]]);
  return DB::transaction(function()use($request,$damageCase,$data){
   $case=RentalDamageCase::whereKey($damageCase->id)->lockForUpdate()->firstOrFail();
   $allowed=['open'=>['in_review','resolved'],'in_review'=>['resolved'],'resolved'=>['in_review']];
   abort_unless(in_array($data['status'],$allowed[$case->status]??[],true),422,'Invalid damage case status transition.');
   $before=$case->status;
   $case->update(['status'=>$data['status'],'resolution'=>$data['status']==='resolved'?$data['resolution']:null,'resolved_by'=>$data['status']==='resolved'?$request->user()->id:null,'resolved_at'=>$data['status']==='resolved'?now():null]);
   DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>'rental.damage_case.updated','resource_type'=>'rental_damage_case','resource_id'=>$case->public_id,'before'=>json_encode(['status'=>$before]),'after'=>json_encode(['status'=>$case->status,'resolution'=>$case->resolution]),'request_id'=>$request->header('X-Request-ID'),'ip_address'=>$request->ip(),'created_at'=>now()]);
   return response()->json(['data'=>['public_id'=>$case->public_id,'status'=>$case->status]]);
  });
 }
}
