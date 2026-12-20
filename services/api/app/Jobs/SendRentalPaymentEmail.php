<?php
namespace App\Jobs;
use App\Models\{CarRental,MaestroNotificationProvider};
use App\Services\MaestroNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue,SerializesModels};
use Illuminate\Support\Facades\{DB,Mail};
class SendRentalPaymentEmail implements ShouldQueue {
 use Dispatchable,InteractsWithQueue,Queueable,SerializesModels;
 public int $tries=1;
 public function __construct(public string $messageId){}
 public function handle(MaestroNotificationService $service):void {
  if(!DB::table('rental_payment_messages')->where('public_id',$this->messageId)->where('status','queued')->update(['status'=>'sending','updated_at'=>now()]))return;
  try{$msg=DB::table('rental_payment_messages')->where('public_id',$this->messageId)->first();$payment=DB::table('rental_payment_requests')->where('id',$msg->rental_payment_request_id)->first();$rental=CarRental::with('customer','account')->findOrFail($payment->car_rental_id);$settings=$service->settings();if($payment->status!=='pending'||$rental->customer->testing||!($settings['channels']['email']??false)||!($settings['types']['payment_update']??false))throw new \RuntimeException('Delivery no longer allowed.');$account=$rental->account;if($account&&is_array($account->notification_preferences)&&array_key_exists('email',$account->notification_preferences)&&!$account->notification_preferences['email'])throw new \RuntimeException('Customer preference changed.');$p=MaestroNotificationProvider::where('channel','email')->where('driver','smtp')->firstOrFail();$s=$p->settings;if(!$p->secret)throw new \RuntimeException('Provider unavailable.');$html=$service->renderEmailHtml($msg->body,[],$msg->locale);$mailer=Mail::build(['transport'=>'smtp','host'=>$s['host'],'port'=>(int)$s['port'],'scheme'=>$s['encryption']==='ssl'?'smtps':'smtp','require_tls'=>true,'username'=>($s['username']??null)?:null,'password'=>$p->secret,'timeout'=>10]);$mailer->send(['html'=>'emails.rendered','text'=>'emails.plain'],['html'=>$html,'body'=>$msg->body],fn($m)=>$m->to($msg->recipient)->from($s['from_address'],$s['from_name'])->subject($msg->locale==='ar'?'طلب دفع مايسترو':'Maestro payment request'));DB::table('rental_payment_messages')->where('id',$msg->id)->update(['status'=>'sent','sent_at'=>now(),'updated_at'=>now()]);}catch(\Throwable $e){DB::table('rental_payment_messages')->where('public_id',$this->messageId)->update(['status'=>'failed','updated_at'=>now()]);}
 }
}
