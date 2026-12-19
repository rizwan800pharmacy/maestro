<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\MaestroNotificationProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class MaestroNotificationProviderController extends Controller {
 private function publicData(MaestroNotificationProvider $p):array{return ['channel'=>$p->channel,'driver'=>$p->driver,'settings'=>$p->settings,'secret_configured'=>!empty($p->secret),'delivery_enabled'=>false];}
 public function index(){return response()->json(['data'=>MaestroNotificationProvider::orderBy('channel')->get()->map(fn($p)=>$this->publicData($p))]);}
 public function update(Request $r,string $channel){abort_unless(in_array($channel,['email','sms','whatsapp'],true),404);
  $drivers=['email'=>'smtp','sms'=>'twilio','whatsapp'=>'meta_cloud'];
  $rules=['driver'=>['required',Rule::in([$drivers[$channel]])],'secret'=>['nullable','string','max:4000'],'clear_secret'=>['sometimes','boolean']];
  if($channel==='email')$rules+=['settings'=>['required','array:host,port,encryption,username,from_address,from_name'],'settings.host'=>['required','string','max:253'],'settings.port'=>['required','integer','between:1,65535'],'settings.encryption'=>['required',Rule::in(['tls','ssl'])],'settings.username'=>['nullable','string','max:255'],'settings.from_address'=>['required','email:rfc','max:255'],'settings.from_name'=>['required','string','max:120']];
  if($channel==='sms')$rules+=['settings'=>['required','array:account_sid,from_number'],'settings.account_sid'=>['required','string','max:100'],'settings.from_number'=>['required','regex:/^\\+[1-9][0-9]{7,14}$/']];
  if($channel==='whatsapp')$rules+=['settings'=>['required','array:phone_number_id,business_account_id'],'settings.phone_number_id'=>['required','regex:/^[0-9]{5,32}$/'],'settings.business_account_id'=>['nullable','regex:/^[0-9]{5,32}$/']];
  $d=$r->validate($rules);if(!empty($d['secret'])&&($d['clear_secret']??false))throw \Illuminate\Validation\ValidationException::withMessages(['secret'=>'Provide a new secret or clear it, not both.']);
  return DB::transaction(function()use($r,$d,$channel){$p=MaestroNotificationProvider::firstOrNew(['channel'=>$channel]);$p->driver=$d['driver'];$p->settings=$d['settings'];if(!empty($d['secret']))$p->secret=$d['secret'];elseif($d['clear_secret']??false)$p->secret=null;$p->save();DB::table('audit_logs')->insert(['actor_id'=>$r->user()->id,'organization_id'=>$r->attributes->get('organization')->id,'action'=>'maestro.notification_provider.updated','resource_type'=>'maestro_notification_provider','resource_id'=>$channel,'after'=>json_encode(['channel'=>$channel,'driver'=>$p->driver,'secret_configured'=>!empty($p->secret)]),'created_at'=>now()]);return response()->json(['data'=>$this->publicData($p)]);});
 }
}
