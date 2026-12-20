<?php
namespace App\Jobs;
use App\Models\MaestroNotificationProvider;
use App\Services\{MaestroNotificationService,MaestroStaffNotificationService};
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue,SerializesModels};
use Illuminate\Support\Facades\{DB,Mail};
class SendMaestroStaffEmail implements ShouldQueue {
 use Dispatchable,InteractsWithQueue,Queueable,SerializesModels;
 public int $tries=1;
 public function __construct(public string $deliveryId){}
 public function handle(MaestroStaffNotificationService $routing,MaestroNotificationService $templates):void {
  if(!DB::table('maestro_staff_notification_deliveries')->where('public_id',$this->deliveryId)->where('status','queued')->update(['status'=>'sending','updated_at'=>now()]))return;
  try{$item=DB::table('maestro_staff_notification_deliveries')->where('public_id',$this->deliveryId)->first();$route=$routing->settings()[$item->event]??null;if(!$route||!$route['enabled']||!$route['email_enabled']||!in_array($item->recipient,$route['emails'],true))throw new \RuntimeException('Routing disabled.');$p=MaestroNotificationProvider::where('channel','email')->where('driver','smtp')->firstOrFail();if(!$p->secret)throw new \RuntimeException('SMTP not configured.');$s=$p->settings;$title=$item->event==='rental_requested'?'New rental request':'New website enquiry';$body="$title\n\nReference: {$item->reference}\n\nSign in to the Maestro back office to review the details.";$html=$templates->renderEmailHtml($body,[],'en');$mailer=Mail::build(['transport'=>'smtp','host'=>$s['host'],'port'=>(int)$s['port'],'scheme'=>$s['encryption']==='ssl'?'smtps':'smtp','require_tls'=>true,'username'=>($s['username']??null)?:null,'password'=>$p->secret,'timeout'=>10]);$mailer->send(['html'=>'emails.rendered','text'=>'emails.plain'],['html'=>$html,'body'=>$body],fn($m)=>$m->to($item->recipient)->from($s['from_address'],$s['from_name'])->subject('Maestro · '.$title));DB::table('maestro_staff_notification_deliveries')->where('id',$item->id)->update(['status'=>'sent','sent_at'=>now(),'updated_at'=>now()]);}catch(\Throwable $e){DB::table('maestro_staff_notification_deliveries')->where('public_id',$this->deliveryId)->update(['status'=>'failed','updated_at'=>now()]);}
 }
}
