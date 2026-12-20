<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Services\MaestroNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MaestroNotificationController extends Controller {
 public function authSettings(){return response()->json(['data'=>['testing_mode'=>(bool)(PlatformSetting::where('group','maestro_auth')->where('key','testing')->first()?->value['enabled']??false),'local_only'=>true]]);}
 public function updateAuthSettings(Request $request){$d=$request->validate(['testing_mode'=>['required','boolean']]);if($d['testing_mode']&&!app()->environment(['local','testing']))abort(422,'Testing mode is available only in local environments.');DB::transaction(function()use($request,$d){PlatformSetting::updateOrCreate(['group'=>'maestro_auth','key'=>'testing'],['value'=>['enabled'=>$d['testing_mode']],'updated_by'=>$request->user()->id]);DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>'maestro.auth.testing_mode.updated','resource_type'=>'maestro_auth_settings','resource_id'=>'testing','after'=>json_encode(['enabled'=>$d['testing_mode']]),'created_at'=>now()]);});return $this->authSettings();}
 public function index(MaestroNotificationService $service){return response()->json(['data'=>$service->settings(),'meta'=>['delivery_enabled'=>false,'variables'=>MaestroNotificationService::VARIABLES]]);}
 public function bookingDeliveries(){return response()->json(['data'=>DB::table('maestro_booking_email_deliveries as delivery')->join('car_rentals as rental','rental.id','=','delivery.car_rental_id')->orderByDesc('delivery.id')->limit(100)->get(['delivery.public_id','delivery.event','delivery.recipient','delivery.status','delivery.created_at','delivery.sent_at','rental.reference'])])->header('Cache-Control','private, no-store');}
 public function update(Request $request,MaestroNotificationService $service){
  $rules=['channels'=>['required','array:email,sms,whatsapp'],'types'=>['required','array:'.implode(',',MaestroNotificationService::TYPES)],'templates'=>['present','array','max:60']];
  foreach(MaestroNotificationService::CHANNELS as $channel)$rules['channels.'.$channel]=['required','boolean'];
  foreach(MaestroNotificationService::TYPES as $type)$rules['types.'.$type]=['required','boolean'];
  $rules+=['templates.*.type'=>['required',Rule::in(MaestroNotificationService::TYPES)],'templates.*.channel'=>['required',Rule::in(MaestroNotificationService::CHANNELS)],'templates.*.locale'=>['required',Rule::in(['en','ar'])],'templates.*.subject'=>['nullable','string','max:255'],'templates.*.body'=>['required','string','max:4000']];
  $data=$request->validate($rules);$seen=[];
  foreach($data['templates'] as $template){$key=implode(':',[$template['type'],$template['channel'],$template['locale']]);if(isset($seen[$key]))throw \Illuminate\Validation\ValidationException::withMessages(['templates'=>'Each message type, channel and language must be unique.']);$seen[$key]=true;$service->render(($template['subject']??'').' '.$template['body'],[]);}
  DB::transaction(function()use($request,$data){PlatformSetting::updateOrCreate(['group'=>'maestro_notifications','key'=>'configuration'],['value'=>$data,'updated_by'=>$request->user()->id]);DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>'maestro.notifications.updated','resource_type'=>'maestro_notification_settings','resource_id'=>'configuration','after'=>json_encode(['channels'=>$data['channels'],'types'=>$data['types'],'template_count'=>count($data['templates'])]),'created_at'=>now()]);});
  return $this->index($service);
 }
 public function preview(Request $request,MaestroNotificationService $service){$data=$request->validate(['subject'=>['nullable','string','max:255'],'body'=>['required','string','max:4000'],'channel'=>['nullable',Rule::in(MaestroNotificationService::CHANNELS)],'locale'=>['nullable',Rule::in(['en','ar'])],'variables'=>['nullable','array:'.implode(',',MaestroNotificationService::VARIABLES)],'variables.*'=>['nullable','string','max:1000']]);$variables=$data['variables']??[];$result=['subject'=>$service->render($data['subject']??'',$variables),'body'=>$service->render($data['body'],$variables)];if(($data['channel']??null)==='email')$result['html']=$service->renderEmailHtml($data['body'],$variables,$data['locale']??'en');return response()->json(['data'=>$result]);}
}
