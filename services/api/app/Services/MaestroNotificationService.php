<?php
namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\MaestroNotificationProvider;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class MaestroNotificationService {
 public const CHANNELS=['email','sms','whatsapp'];
 public const TYPES=['booking_requested','booking_confirmed','booking_cancelled','support_received','payment_update','verification_code'];
 public const VARIABLES=['name','reference','vehicle','status','link','code'];
 public function settings():array {
  return PlatformSetting::where('group','maestro_notifications')->where('key','configuration')->first()?->value ?? ['channels'=>array_fill_keys(self::CHANNELS,false),'types'=>array_fill_keys(self::TYPES,false),'templates'=>[]];
 }
 public function render(string $template,array $variables):string {
  return preg_replace_callback('/{{\s*([a-z_]+)\s*}}/',function($match)use($variables){
   if(!in_array($match[1],self::VARIABLES,true))throw ValidationException::withMessages(['template'=>"Unsupported variable: {$match[1]}"]);
   return (string)($variables[$match[1]]??'');
  },$template);
 }
 public function sendVerificationEmail(string $recipient,string $name,string $code,string $locale='en'):void {
  $configuration=$this->settings();
  abort_unless(($configuration['channels']['email']??false)&&($configuration['types']['verification_code']??false),503,'Email verification is not enabled.');
  $provider=MaestroNotificationProvider::where('channel','email')->where('driver','smtp')->first();
  abort_unless($provider && $provider->secret,503,'Email verification provider is not configured.');
  $template=collect($configuration['templates']??[])->first(fn($item)=>$item['type']==='verification_code'&&$item['channel']==='email'&&$item['locale']===$locale);
  abort_unless($template && preg_match('/{{\s*code\s*}}/',$template['body']),503,'An email verification template containing the code is required.');
  $s=$provider->settings;$body=$this->render($template['body'],['name'=>$name,'code'=>$code]);$subject=$this->render($template['subject']??'Maestro verification code',['name'=>$name]);
  $mailer=Mail::build(['transport'=>'smtp','host'=>$s['host'],'port'=>(int)$s['port'],'scheme'=>$s['encryption']==='ssl'?'smtps':'smtp','require_tls'=>true,'username'=>($s['username']??null)?:null,'password'=>$provider->secret,'timeout'=>10]);
  $mailer->raw($body,fn($message)=>$message->to($recipient)->from($s['from_address'],$s['from_name'])->subject($subject?:'Maestro verification code'));
 }
}
