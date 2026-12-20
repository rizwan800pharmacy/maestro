<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\RentalSupportRequest;
use App\Models\CarRental;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
class RentalSupportRequestController extends Controller {
 public function store(Request $r) {
  $phone=$r->input('phone');
  if(is_string($phone) && strlen($phone)<=32 && preg_match('/^\+?[0-9 ().-]+$/D',$phone)) $r->merge(['phone'=>preg_replace('/[^0-9]/','',$phone)]);
  $d=$r->validate(['type'=>['required',Rule::in(['general','accident','breakdown','service','replacement'])],'rental_reference'=>['nullable','string','max:60'],'name'=>['required','string','max:120'],'phone'=>['required','regex:/^\\+?[0-9]{8,15}$/'],'email'=>['nullable','email','max:255'],'location'=>['nullable','string','max:200'],'details'=>['required','string','max:2000'],'police_reference'=>['nullable','string','max:100'],'odometer'=>['nullable','integer','min:0','max:9999999'],'replacement_reason'=>['nullable','string','max:200'],'notification_preferences'=>['nullable','array'],'notification_preferences.email'=>['boolean'],'notification_preferences.sms'=>['boolean'],'notification_preferences.whatsapp'=>['boolean'],'attachments'=>['nullable','array','max:3'],'attachments.*'=>['required','file','mimes:pdf,jpg,jpeg,png,webp','max:5120'],'consent'=>['accepted'],'website'=>['nullable','max:0']]);
  if(($d['notification_preferences']['email']??false)&&empty($d['email']))throw \Illuminate\Validation\ValidationException::withMessages(['email'=>'Provide an email address to request email updates.']);
  $attachments=$d['attachments']??[];unset($d['attachments'],$d['consent'],$d['website']);
  if(isset($d['notification_preferences']))foreach($d['notification_preferences'] as $key=>$value)$d['notification_preferences'][$key]=(bool)$value;
  if($d['type']!=='accident')unset($d['police_reference']);if(!in_array($d['type'],['service','breakdown'],true))unset($d['odometer']);if($d['type']!=='replacement')unset($d['replacement_reason']);
  $d['consented_at']=now();$d['maestro_customer_account_id']=$r->attributes->get('maestro_customer_account_id');$paths=[];
  try {$record=DB::transaction(function()use($d,$attachments,&$paths){
   $record=RentalSupportRequest::create($d);
   if($record->maestro_customer_account_id)DB::table('maestro_account_notifications')->insert(['public_id'=>(string)Str::ulid(),'maestro_customer_account_id'=>$record->maestro_customer_account_id,'type'=>'support_request','reference'=>$record->public_id,'status'=>'new','created_at'=>now(),'updated_at'=>now()]);
   foreach($attachments as $i=>$file){
    $path=$file->store('support-requests','rental_inspections');abort_unless($path,500,'Could not store attachment.');$paths[]=$path;
    $id=(string)Str::ulid();DB::table('rental_support_attachments')->insert(['public_id'=>$id,'rental_support_request_id'=>$record->id,'label'=>'Customer attachment '.($i+1),'path'=>$path,'mime'=>$file->getMimeType(),'size'=>$file->getSize(),'uploaded_by'=>null,'created_at'=>now(),'updated_at'=>now()]);
    DB::table('audit_logs')->insert(['actor_id'=>null,'organization_id'=>null,'action'=>'rental.support_attachment.customer_uploaded','resource_type'=>'rental_support_request','resource_id'=>$record->public_id,'after'=>json_encode(['attachment_id'=>$id]),'created_at'=>now()]);
   }
   return $record;
  });}catch(\Throwable $e){foreach($paths as $path)Storage::disk('rental_inspections')->delete($path);throw $e;}
  return response()->json(['data'=>['reference'=>$record->public_id,'status'=>'new']],201);
 }
 public function index(){return response()->json(['data'=>RentalSupportRequest::query()->with(['rental:id,public_id,reference,rental_vehicle_id,rental_customer_id,status','rental.vehicle:id,name','rental.customer:id,name,phone'])->latest()->limit(200)->get(['public_id','car_rental_id','type','status','rental_reference','name','phone','email','location','details','police_reference','odometer','replacement_reason','notification_preferences','created_at'])->map(function($item){$data=$item->only(['public_id','type','status','rental_reference','name','phone','email','location','details','police_reference','odometer','replacement_reason','notification_preferences','created_at']);$data['linked_rental']=$item->rental?$this->rentalSummary($item->rental):null;return $data;})]);}
 private function rentalSummary(CarRental $rental):array{return ['public_id'=>$rental->public_id,'reference'=>$rental->reference,'status'=>$rental->status,'vehicle'=>$rental->vehicle->name,'customer_name'=>$rental->customer->name,'customer_phone'=>$rental->customer->phone];}
 public function lookupRental(Request $request){$data=$request->validate(['reference'=>['required','string','max:60']]);$rental=CarRental::with('vehicle','customer')->where('reference',$data['reference'])->firstOrFail();return response()->json(['data'=>$this->rentalSummary($rental)]);}
 public function linkRental(Request $request,RentalSupportRequest $supportRequest){
  $data=$request->validate(['rental_id'=>['required','string','size:26',Rule::exists('car_rentals','public_id')],'verified'=>['accepted']]);
  return DB::transaction(function()use($request,$supportRequest,$data){
   $item=RentalSupportRequest::whereKey($supportRequest->id)->lockForUpdate()->firstOrFail();$rental=CarRental::with('vehicle','customer')->where('public_id',$data['rental_id'])->firstOrFail();$before=$item->car_rental_id;
   if($before!==$rental->id && \App\Models\RentalReplacementProposal::where('rental_support_request_id',$item->id)->whereIn('status',['proposed','reserved','active'])->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['rental_id'=>'Cancel the proposal or reservation, or record the replacement return, before changing the linked rental.']);
   $item->update(['car_rental_id'=>$rental->id]);
   DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>'rental.support_request.rental_linked','resource_type'=>'rental_support_request','resource_id'=>$item->public_id,'before'=>json_encode(['car_rental_id'=>$before]),'after'=>json_encode(['rental_reference'=>$rental->reference]),'request_id'=>$request->header('X-Request-ID'),'ip_address'=>$request->ip(),'created_at'=>now()]);
   return response()->json(['data'=>['linked_rental'=>$this->rentalSummary($rental)]]);
  });
 }
 public function status(Request $r,RentalSupportRequest $supportRequest){$d=$r->validate(['status'=>['required',Rule::in(['new','in_progress','resolved','closed'])]]);return DB::transaction(function()use($supportRequest,$d){$item=RentalSupportRequest::whereKey($supportRequest->id)->lockForUpdate()->firstOrFail();if(in_array($d['status'],['resolved','closed'],true)&&\App\Models\RentalReplacementProposal::where('rental_support_request_id',$item->id)->whereIn('status',['proposed','reserved','active'])->exists())throw \Illuminate\Validation\ValidationException::withMessages(['status'=>'Cancel the proposal or reservation, or record the replacement return, before closing this request.']);$changed=$item->status!==$d['status'];$item->update($d);if($changed&&$item->maestro_customer_account_id)DB::table('maestro_account_notifications')->insert(['public_id'=>(string)Str::ulid(),'maestro_customer_account_id'=>$item->maestro_customer_account_id,'type'=>'support_request','reference'=>$item->public_id,'status'=>$item->status,'created_at'=>now(),'updated_at'=>now()]);return response()->json(['data'=>['reference'=>$item->public_id,'status'=>$item->status]]);});}
}
