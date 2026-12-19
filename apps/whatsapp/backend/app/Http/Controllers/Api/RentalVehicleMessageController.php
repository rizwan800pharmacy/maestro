<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
class RentalVehicleMessageController extends Controller {
 public function send(Request $request,WhatsAppService $wa) {
  $data=$request->validate(['conversation_id'=>['required','integer'],'vehicle_ids'=>['required','array','min:1','max:3'],'vehicle_ids.*'=>['required','distinct','regex:/^[0-9A-HJKMNP-TV-Z]{26}$/'],'pickup_date'=>['nullable','required_with:return_date','date_format:Y-m-d'],'return_date'=>['nullable','required_with:pickup_date','date_format:Y-m-d','after:pickup_date']]);
  $tenant=(int)($request->user()?->tenant_id ?? 0);abort_unless($tenant,403);
  $conversation=Conversation::withoutGlobalScope('tenant')->with('contact')->where('tenant_id',$tenant)->findOrFail($data['conversation_id']);
  abort_unless($conversation->session_expires_at && $conversation->session_expires_at->isFuture(),422,'The 24-hour WhatsApp reply window has expired. A template is required to reopen the conversation.');
  $to=(string)($conversation->contact?->phone_e164 ?: $conversation->contact?->wa_id);abort_unless($to,422,'Customer phone is missing.');
  $token=(string)config('services.logisti.integration_token');abort_unless($token!=='',503,'Rental integration is not configured.');
  try {$params=['ids'=>implode(',',$data['vehicle_ids'])];if(!empty($data['pickup_date'])){$params['pickup_date']=$data['pickup_date'];$params['return_date']=$data['return_date'];}
   $response=Http::timeout(15)->acceptJson()->withHeaders(['X-Support-Integration-Token'=>$token])->get(rtrim(config('services.logisti.identity_url'),'/').'/api/v1/rental/support/vehicles',$params)->throw();
  }catch(\Throwable $e){return response()->json(['message'=>'Could not verify the current vehicle details.'],502);}
  $vehicles=collect($response->json('data') ?: [])->keyBy('id');
  foreach($data['vehicle_ids'] as $id) if(!$vehicles->has($id)) return response()->json(['message'=>'A selected vehicle is no longer available for those dates. Refresh the search and try again.'],422);
  $base=rtrim((string)$response->json('meta.public_url'),'/');$sent=[];$failed=[];
  foreach($data['vehicle_ids'] as $id) {
   $vehicle=$vehicles->get($id);$image=(string)($vehicle['image_url']??'');if(str_starts_with($image,'/'))$image=$base.$image;
   if(!preg_match('~^https://~i',$image)){if(!config('services.rental_demo')){$failed[]=['vehicle_id'=>$id,'reason'=>'A public HTTPS vehicle image is required.'];break;} $image=(string)($vehicle['image_url']??'');if(str_starts_with($image,'/'))$image=$base.$image;}
   $arabic=$conversation->conversation_language==='ar';$money=fn($n)=>number_format((float)$n,2);
   $caption=$arabic ? "🚗 {$vehicle['name']}\nالفرع: {$vehicle['branch']}\nاليومي: {$money($vehicle['daily_rate'])} درهم\nالأسبوعي: {$money($vehicle['weekly_rate'])} درهم\nالشهري: {$money($vehicle['monthly_rate'])} درهم\nالتأمين: {$money($vehicle['deposit'])} درهم" : "🚗 {$vehicle['name']}\nBranch: {$vehicle['branch']}\nDaily: AED {$money($vehicle['daily_rate'])}\nWeekly: AED {$money($vehicle['weekly_rate'])}\nMonthly: AED {$money($vehicle['monthly_rate'])}\nDeposit: AED {$money($vehicle['deposit'])}";
   if(!empty($vehicle['quote'])) {$caption.= $arabic ? "\nالإجمالي التقديري شامل الضريبة: {$money($vehicle['quote']['total_amount'])} درهم" : "\nEstimated total incl. VAT: AED {$money($vehicle['quote']['total_amount'])}"; $caption.="\n{$data['pickup_date']} → {$data['return_date']}";}
   $caption.=$arabic ? "\nالأسعار والتوفر رهن تأكيد الفريق." : "\nRates and availability are subject to team confirmation.";
   $message=Message::create(['id'=>(string)Str::ulid(),'tenant_id'=>$tenant,'conversation_id'=>$conversation->id,'direction'=>'out','type'=>'image','body'=>$caption,'send_status'=>'queued','metadata'=>['media'=>['url'=>$image,'mime'=>'image/jpeg'],'vehicle_id'=>$id,'vehicle_name'=>$vehicle['name'],'demo'=>(bool)config('services.rental_demo')]]);
   try {if(config('services.rental_demo')){$result=[];}else{$result=$wa->sendMediaByUrl($to,'image',$image,$caption);if(!data_get($result,'messages.0.id'))throw new \RuntimeException('WhatsApp did not return a message ID.');}
    $message->update(['send_status'=>'sent','sent_at'=>now(),'wamid'=>data_get($result,'messages.0.id')]);$sent[]=['vehicle_id'=>$id,'message_id'=>$message->id];
    $conversation->update(['last_agent_reply_at'=>now(),'last_message_at'=>now(),'logisti_ai_handoff_at'=>now()]);
   }catch(\Throwable $e){$message->update(['send_status'=>'failed']);$failed[]=['vehicle_id'=>$id,'reason'=>'WhatsApp could not send this vehicle.'];break;}
  }
  return response()->json(['sent'=>$sent,'failed'=>$failed,'demo'=>(bool)config('services.rental_demo')],$failed ? 207 : 200);
 }
}
