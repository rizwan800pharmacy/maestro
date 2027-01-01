<?php
namespace App\Jobs;
use App\Services\MaestroPushSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
class SendMaestroPushCampaign implements ShouldQueue {
 use Queueable;
 public int $tries=1;
 public int $timeout=900;
 public function __construct(public int $campaignId){}
 public function handle(MaestroPushSender $sender):void {
  $campaign=DB::table('maestro_push_campaigns')->where('id',$this->campaignId)->first();if(!$campaign||$campaign->status!=='queued')return;
  if($campaign->audience==='customer'&&!$campaign->maestro_customer_account_id){DB::table('maestro_push_campaigns')->where('id',$campaign->id)->update(['status'=>'failed','finished_at'=>now(),'updated_at'=>now()]);return;}
  DB::table('maestro_push_campaigns')->where('id',$campaign->id)->update(['status'=>'sending','updated_at'=>now()]);
  $data=['type'=>$campaign->type];if($campaign->type==='vehicle')$data['vehicle_id']=$campaign->target_id;if($campaign->type==='rental')$data['rental_id']=$campaign->target_id;
  try{$result=$sender->sendAudience($campaign->audience,$campaign->maestro_customer_account_id,$campaign->title,$campaign->body,$data);DB::table('maestro_push_campaigns')->where('id',$campaign->id)->update([...$result,'status'=>$result['failed']?'completed_with_errors':'completed','finished_at'=>now(),'updated_at'=>now()]);}
  catch(\Throwable $e){DB::table('maestro_push_campaigns')->where('id',$campaign->id)->update(['status'=>'failed','finished_at'=>now(),'updated_at'=>now()]);throw $e;}
 }
}
