<?php
namespace Database\Seeders;

use App\Models\PlatformSetting;
use App\Services\MaestroNotificationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MaestroEmailTemplateSeeder extends Seeder {
 public function run():void {
  DB::transaction(function(){
   $setting=PlatformSetting::where('group','maestro_notifications')->where('key','configuration')->lockForUpdate()->first();
   $config=$setting?->value??app(MaestroNotificationService::class)->settings();$existing=$config['templates']??[];
   $templates=[
    ['verification_code','en','Your Maestro verification code',"Hello {{name}},\n\nYour verification code is **{{code}}**.\n\nThis code expires in 10 minutes. If you did not request it, you can ignore this message."],
    ['verification_code','ar','رمز التحقق من مايسترو',"مرحباً {{name}}،\n\nرمز التحقق الخاص بك هو **{{code}}**.\n\nتنتهي صلاحية الرمز خلال 10 دقائق. إذا لم تطلب الرمز، يمكنك تجاهل هذه الرسالة."],
    ['booking_requested','en','We received your rental request · {{reference}}',"Hello {{name}},\n\nThank you for choosing Maestro. We have received your request for **{{vehicle}}**.\n\nReference: **{{reference}}**\n\nOur team will review your request and contact you with the next steps. Your booking is not confirmed yet."],
    ['booking_requested','ar','استلمنا طلب التأجير · {{reference}}',"مرحباً {{name}}،\n\nشكراً لاختيارك مايسترو. استلمنا طلبك لاستئجار **{{vehicle}}**.\n\nالرقم المرجعي: **{{reference}}**\n\nسيراجع فريقنا طلبك ويتواصل معك بشأن الخطوات التالية. لم يتم تأكيد الحجز بعد."],
    ['booking_confirmed','en','Your rental is confirmed · {{reference}}',"Hello {{name}},\n\nYour rental of **{{vehicle}}** has been confirmed.\n\nReference: **{{reference}}**\n\nOur team will share your pickup and return details with you. We look forward to welcoming you."],
    ['booking_confirmed','ar','تم تأكيد حجزك · {{reference}}',"مرحباً {{name}}،\n\nتم تأكيد حجزك لسيارة **{{vehicle}}**.\n\nالرقم المرجعي: **{{reference}}**\n\nسيشاركك فريقنا تفاصيل الاستلام والإرجاع. نتطلع لخدمتك."],
    ['booking_cancelled','en','Your rental request update · {{reference}}',"Hello {{name}},\n\nYour rental request **{{reference}}** has been cancelled.\n\nPlease contact our team if you have any questions or would like to arrange another vehicle."],
    ['booking_cancelled','ar','تحديث طلب التأجير · {{reference}}',"مرحباً {{name}}،\n\nتم إلغاء طلب التأجير **{{reference}}**.\n\nيرجى التواصل مع فريقنا إذا كانت لديك أي أسئلة أو رغبت في حجز سيارة أخرى."],
    ['support_received','en','We received your support request · {{reference}}',"Hello {{name}},\n\nWe have received your support request **{{reference}}**.\n\nOur team will review the details. If you need urgent assistance, please call us directly."],
    ['support_received','ar','استلمنا طلب الدعم · {{reference}}',"مرحباً {{name}}،\n\nاستلمنا طلب الدعم الخاص بك **{{reference}}**.\n\nسيراجع فريقنا التفاصيل. إذا كنت بحاجة إلى مساعدة عاجلة، يرجى الاتصال بنا مباشرة."],
    ['payment_update','en','Payment update · {{reference}}',"Hello {{name}},\n\nThere is an update to your payment for **{{reference}}**.\n\nStatus: **{{status}}**\n\nPlease contact our team if you have any questions."],
    ['payment_update','ar','تحديث الدفع · {{reference}}',"مرحباً {{name}}،\n\nيوجد تحديث للدفع الخاص بالمرجع **{{reference}}**.\n\nالحالة: **{{status}}**\n\nيرجى التواصل مع فريقنا إذا كانت لديك أي أسئلة."],
   ];
   foreach($templates as [$type,$locale,$subject,$body]){if(!collect($existing)->contains(fn($t)=>($t['type']??null)===$type&&($t['channel']??null)==='email'&&($t['locale']??null)===$locale))$existing[]=['type'=>$type,'channel'=>'email','locale'=>$locale,'subject'=>$subject,'body'=>$body];}
   $config['templates']=$existing;PlatformSetting::updateOrCreate(['group'=>'maestro_notifications','key'=>'configuration'],['value'=>$config]);
  });
 }
}
