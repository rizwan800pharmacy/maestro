<?php
namespace App\Services;
use App\Models\PlatformSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class MaestroStaffNotificationService {
 public const EVENTS=['rental_requested','enquiry_received','renewal_requested'];
 public function settings():array {$data=PlatformSetting::where('group','maestro_staff_notifications')->where('key','routing')->first()?->value??[];foreach(self::EVENTS as $event)$data[$event]=array_replace(['enabled'=>false,'email_enabled'=>false,'whatsapp_enabled'=>false,'emails'=>[],'phones'=>[]],$data[$event]??[]);return $data;}
 public function queue(string $event,string $reference):void {if(!in_array($event,['rental_requested','enquiry_received'],true))return;$route=$this->settings()[$event];if(!$route['enabled']||!$route['email_enabled'])return;foreach($route['emails'] as $recipient){$id=(string)Str::ulid();$added=DB::table('maestro_staff_notification_deliveries')->insertOrIgnore(['public_id'=>$id,'event'=>$event,'reference'=>$reference,'channel'=>'email','recipient'=>$recipient,'status'=>'queued','created_at'=>now(),'updated_at'=>now()]);if($added)\App\Jobs\SendMaestroStaffEmail::dispatch($id)->onQueue('maestro-emails')->afterCommit();}}
}
