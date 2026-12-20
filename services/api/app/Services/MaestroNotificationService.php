<?php
namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\MaestroNotificationProvider;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class MaestroNotificationService {
 public const CHANNELS=['email','sms','whatsapp'];
 public const TYPES=['booking_requested','booking_confirmed','booking_cancelled','booking_reminder','booking_abandoned','pickup_reminder','return_reminder','support_received','payment_update','verification_code'];
 public const VARIABLES=['name','reference','vehicle','status','link','code','pickup_date','return_date','pickup_location','return_location','total_amount','currency'];
 public function settings():array {
  $value=PlatformSetting::where('group','maestro_notifications')->where('key','configuration')->first()?->value??[];$value['channels']=array_replace(array_fill_keys(self::CHANNELS,false),$value['channels']??[]);$value['types']=array_replace(array_fill_keys(self::TYPES,false),$value['types']??[]);$value['templates']=$value['templates']??[];return $value;
 }
 public function render(string $template,array $variables):string {
  return preg_replace_callback('/{{\s*([a-z_]+)\s*}}/',function($match)use($variables){
   if(!in_array($match[1],self::VARIABLES,true))throw ValidationException::withMessages(['template'=>"Unsupported variable: {$match[1]}"]);
   return (string)($variables[$match[1]]??'');
  },$template);
 }
 public function renderEmailHtml(string $template,array $variables,string $locale='en'):string {
  $tokens=[];$index=0;
  $protected=preg_replace_callback('/{{\s*([a-z_]+)\s*}}/',function($match)use($variables,&$tokens,&$index){
   if(!in_array($match[1],self::VARIABLES,true))throw ValidationException::withMessages(['template'=>"Unsupported variable: {$match[1]}"]);
   $token='MAESTROVAR'.(++$index).'ENDTOKEN';$tokens[$token]=e((string)($variables[$match[1]]??''));return $token;
  },$template);
  $content=Str::markdown($protected,['html_input'=>'strip','allow_unsafe_links'=>false]);
  $content=strip_tags($content,'<p><br><strong><em><ul><ol><li><a><blockquote>');
  $content=preg_replace_callback('/<a href="(MAESTROVAR[0-9]+ENDTOKEN)"/',function($match)use($tokens){$url=html_entity_decode($tokens[$match[1]]??'',ENT_QUOTES|ENT_HTML5,'UTF-8');$scheme=strtolower((string)parse_url($url,PHP_URL_SCHEME));return filter_var($url,FILTER_VALIDATE_URL)&&in_array($scheme,['http','https'],true)?$match[0]:'<a';},$content);
  return view('emails.maestro',['content'=>strtr($content,$tokens),'locale'=>$locale==='ar'?'ar':'en'])->render();
 }
 public function queueBookingEmail(\App\Models\CarRental $rental,string $event):bool {
  if(!in_array($event,['booking_requested','booking_confirmed','booking_cancelled'],true)||$rental->customer->testing||!$rental->notification_email)return false;
  $settings=$this->settings();if(!($settings['channels']['email']??false)||!($settings['types'][$event]??false))return false;
  $account=$rental->account;if($account&&is_array($account->notification_preferences)&&array_key_exists('email',$account->notification_preferences)&&!$account->notification_preferences['email'])return false;
  $id=(string)Str::ulid();$inserted=\Illuminate\Support\Facades\DB::table('maestro_booking_email_deliveries')->insertOrIgnore(['public_id'=>$id,'car_rental_id'=>$rental->id,'event'=>$event,'recipient'=>$rental->notification_email,'status'=>'queued','created_at'=>now(),'updated_at'=>now()]);
  if($inserted)\App\Jobs\SendMaestroBookingEmail::dispatch($id)->onQueue('maestro-emails')->afterCommit();
  return (bool)$inserted;
 }
 public function sendBookingEmail(\App\Models\CarRental $rental,string $event,string $recipient):void {
  $configuration=$this->settings();if(!($configuration['channels']['email']??false)||!($configuration['types'][$event]??false))throw new \RuntimeException('Email delivery disabled.');
  $account=$rental->account;if($account&&is_array($account->notification_preferences)&&array_key_exists('email',$account->notification_preferences)&&!$account->notification_preferences['email'])throw new \RuntimeException('Email preference disabled.');
  $locale=($account?->preferred_locale??$rental->notification_locale)==='ar'?'ar':'en';$template=collect($configuration['templates']??[])->first(fn($t)=>($t['type']??null)===$event&&($t['channel']??null)==='email'&&($t['locale']??null)===$locale);if(!$template)throw new \RuntimeException('Email template not configured.');
  $provider=MaestroNotificationProvider::where('channel','email')->where('driver','smtp')->first();if(!$provider||!$provider->secret)throw new \RuntimeException('Email provider not configured.');
  $v=['name'=>$rental->notification_name??$rental->customer->name,'reference'=>$rental->reference,'vehicle'=>$rental->vehicle->name,'status'=>$rental->status,'link'=>config('rental.public_url').'/customer-account?section=bookings','pickup_date'=>$rental->pickup_date->toDateString(),'return_date'=>$rental->return_date->toDateString(),'pickup_location'=>$rental->pickup_location,'return_location'=>$rental->return_location,'total_amount'=>number_format((float)$rental->total_amount,2,'.',''),'currency'=>'AED'];$body=$this->render($template['body'],$v);$html=$this->renderEmailHtml($template['body'],$v,$locale);$subject=$this->render($template['subject']??'Maestro booking update',$v);$s=$provider->settings;
  $mailer=Mail::build(['transport'=>'smtp','host'=>$s['host'],'port'=>(int)$s['port'],'scheme'=>$s['encryption']==='ssl'?'smtps':'smtp','require_tls'=>true,'username'=>($s['username']??null)?:null,'password'=>$provider->secret,'timeout'=>10]);$mailer->send(['html'=>'emails.rendered','text'=>'emails.plain'],['html'=>$html,'body'=>$body],fn($m)=>$m->to($recipient)->from($s['from_address'],$s['from_name'])->subject($subject?:'Maestro booking update'));
 }
 public function sendVerificationEmail(string $recipient,string $name,string $code,string $locale='en'):void {
  $configuration=$this->settings();
  abort_unless(($configuration['channels']['email']??false)&&($configuration['types']['verification_code']??false),503,'Email verification is not enabled.');
  $provider=MaestroNotificationProvider::where('channel','email')->where('driver','smtp')->first();
  abort_unless($provider && $provider->secret,503,'Email verification provider is not configured.');
  $template=collect($configuration['templates']??[])->first(fn($item)=>$item['type']==='verification_code'&&$item['channel']==='email'&&$item['locale']===$locale);
  abort_unless($template && preg_match('/{{\s*code\s*}}/',$template['body']),503,'An email verification template containing the code is required.');
  $s=$provider->settings;$variables=['name'=>$name,'code'=>$code];$body=$this->render($template['body'],$variables);$html=$this->renderEmailHtml($template['body'],$variables,$locale);$subject=$this->render($template['subject']??'Maestro verification code',['name'=>$name]);
  $mailer=Mail::build(['transport'=>'smtp','host'=>$s['host'],'port'=>(int)$s['port'],'scheme'=>$s['encryption']==='ssl'?'smtps':'smtp','require_tls'=>true,'username'=>($s['username']??null)?:null,'password'=>$provider->secret,'timeout'=>10]);
  $mailer->send(['html'=>'emails.rendered','text'=>'emails.plain'],['html'=>$html,'body'=>$body],fn($message)=>$message->to($recipient)->from($s['from_address'],$s['from_name'])->subject($subject?:'Maestro verification code'));
 }
}
