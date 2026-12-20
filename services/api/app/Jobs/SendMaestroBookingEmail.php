<?php
namespace App\Jobs;

use App\Models\CarRental;
use App\Services\MaestroNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class SendMaestroBookingEmail implements ShouldQueue {
 use Dispatchable,InteractsWithQueue,Queueable,SerializesModels;
 public int $tries=1;
 public function __construct(public string $deliveryId){}
 public function handle(MaestroNotificationService $service):void {
  $claimed=DB::table('maestro_booking_email_deliveries')->where('public_id',$this->deliveryId)->where('status','queued')->update(['status'=>'sending','updated_at'=>now()]);if(!$claimed)return;
  try{$delivery=DB::table('maestro_booking_email_deliveries')->where('public_id',$this->deliveryId)->first();$rental=CarRental::with('customer','vehicle','account')->findOrFail($delivery->car_rental_id);if($rental->customer->testing)throw new \RuntimeException('Testing booking.');$valid=match($delivery->event){'booking_requested'=>$rental->status==='requested'&&(!$rental->hold_expires_at||$rental->hold_expires_at->isFuture()),'booking_confirmed'=>in_array($rental->status,['confirmed','active','completed'],true),'booking_cancelled'=>$rental->status==='cancelled',default=>false};if(!$valid){DB::table('maestro_booking_email_deliveries')->where('id',$delivery->id)->update(['status'=>'superseded','updated_at'=>now()]);return;}$service->sendBookingEmail($rental,$delivery->event,$delivery->recipient);DB::table('maestro_booking_email_deliveries')->where('id',$delivery->id)->update(['status'=>'sent','sent_at'=>now(),'updated_at'=>now()]);}
  catch(\Throwable $e){DB::table('maestro_booking_email_deliveries')->where('public_id',$this->deliveryId)->update(['status'=>'failed','updated_at'=>now()]);}
 }
}
