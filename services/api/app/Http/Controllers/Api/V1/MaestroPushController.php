<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Jobs\SendMaestroPushCampaign;
use App\Models\MaestroCustomerAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class MaestroPushController extends Controller {
 public function index(Request $request){$items=DB::table('maestro_push_campaigns')->where('organization_id',$request->attributes->get('organization')->id)->orderByDesc('id')->limit(30)->get(['public_id','audience','title','type','status','devices','accepted','failed','created_at','finished_at']);return response()->json(['data'=>$items])->header('Cache-Control','private, no-store');}
 public function send(Request $request){
  $d=$request->validate(['audience'=>['required',Rule::in(['all','accounts','guests','customer'])],'customer_id'=>['required_if:audience,customer','nullable','string','max:100'],'title'=>['required','string','max:150'],'body'=>['required','string','max:1000'],'type'=>['required',Rule::in(['general','vehicle','offer','rental'])],'target_id'=>['required_if:type,vehicle,rental','nullable','string','max:100','regex:/^[A-Za-z0-9_-]+$/']]);
  $account=$d['audience']==='customer'?MaestroCustomerAccount::where('public_id',$d['customer_id'])->firstOrFail():null;
  if($d['type']==='rental'&&(!$account||!DB::table('car_rentals')->where('public_id',$d['target_id'])->where('maestro_customer_account_id',$account->id)->exists()))throw ValidationException::withMessages(['target_id'=>'Choose a rental belonging to the selected customer.']);
  if($d['type']==='vehicle'&&!DB::table('rental_vehicles')->where('public_id',$d['target_id'])->exists())throw ValidationException::withMessages(['target_id'=>'Choose an existing vehicle.']);
  $id=DB::transaction(function()use($request,$d,$account){$public=(string)Str::ulid();$id=DB::table('maestro_push_campaigns')->insertGetId(['public_id'=>$public,'organization_id'=>$request->attributes->get('organization')->id,'actor_id'=>$request->user()->id,'audience'=>$d['audience'],'maestro_customer_account_id'=>$account?->id,'title'=>$d['title'],'body'=>$d['body'],'type'=>$d['type'],'target_id'=>$d['target_id']??null,'status'=>'queued','created_at'=>now(),'updated_at'=>now()]);DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>'maestro.push.queued','resource_type'=>'maestro_push_campaign','resource_id'=>$public,'after'=>json_encode(['audience'=>$d['audience'],'type'=>$d['type']]),'created_at'=>now()]);SendMaestroPushCampaign::dispatch($id)->afterCommit();return $public;});
  return response()->json(['data'=>['id'=>$id,'status'=>'queued']],202)->header('Cache-Control','private, no-store');
 }
}
