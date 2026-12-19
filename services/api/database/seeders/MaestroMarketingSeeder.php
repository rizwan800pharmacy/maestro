<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\{User,MarketingCampaign,MarketingForm,CrmLead,SocialAccount,SocialPost};
class MaestroMarketingSeeder extends Seeder {
 public function run():void {
  $user=User::where('email','demo@maestro.local')->firstOrFail();
  $campaign=MarketingCampaign::firstOrCreate(['slug'=>'dubai-weekend-drives'],['name'=>'Dubai Weekend Drives (Demo)','status'=>'active','channel'=>'social','source'=>'instagram','medium'=>'organic_social','content'=>'weekend-fleet','budget'=>1500,'created_by'=>$user->id,'settings'=>['demo'=>true]]);
  $form=MarketingForm::firstOrCreate(['slug'=>'rental-enquiry'],['name'=>'Rental requests','status'=>'published','current_version'=>1,'created_by'=>$user->id,'campaign_id'=>null]);
  $version=$form->versions()->firstOrCreate(['version'=>1],['fields'=>[['name'=>'name','label'=>'Name','type'=>'text','required'=>true],['name'=>'phone','label'=>'Phone','type'=>'tel','required'=>true]],'consent_text'=>'I agree to be contacted about this rental request.','success_message'=>'Thank you. Our team will contact you.','created_by'=>$user->id]);
  foreach([['Sofia Martinez (Demo)','971500000101','instagram','qualified','BMW 320i'],['Emma Wilson (Demo)','971500000103','facebook','contacted','Lamborghini Huracan Spyder'],['Daniel Chen (Demo)','971500000104','linkedin','new','JAC J7 Sportback']] as [$name,$phone,$source,$status,$vehicle]) CrmLead::firstOrCreate(['integration_key'=>'demo-rental-lead-'.$phone],['marketing_form_id'=>$form->id,'marketing_form_version_id'=>$version->id,'name'=>$name,'phone'=>$phone,'status'=>$status,'message'=>'Demo enquiry for '.$vehicle,'data'=>['vehicle_name'=>$vehicle],'attribution'=>['utm_source'=>$source,'utm_medium'=>'organic_social','utm_campaign'=>'dubai-weekend-drives'],'consent_text'=>null,'ip_hash'=>hash_hmac('sha256','demo',config('app.key'))]);
  if (env('MAESTRO_LIVE_SOCIAL', false)) {
   foreach (['facebook'=>['META_FACEBOOK_PAGE_ID','META_FACEBOOK_PAGE_ACCESS_TOKEN','LOGISTI Facebook Page'], 'instagram'=>['META_INSTAGRAM_ACCOUNT_ID','META_INSTAGRAM_ACCESS_TOKEN','LOGISTI Instagram']] as $provider=>[$id,$token,$name]) {
    if (env($id) && env($token)) SocialAccount::firstOrCreate(['provider'=>$provider,'provider_account_id'=>env($id)],['name'=>$name,'credential_reference'=>'env:'.$token,'status'=>'active','created_by'=>$user->id]);
   }
   return;
  }
  foreach(['facebook'=>'Facebook','instagram'=>'Instagram','linkedin'=>'LinkedIn'] as $provider=>$label){$account=SocialAccount::firstOrCreate(['provider'=>$provider,'provider_account_id'=>'demo-'.$provider],['name'=>'Maestro '.$label.' (Demo)','credential_reference'=>'env:MAESTRO_DEMO_'.$provider,'status'=>'active','created_by'=>$user->id]);$post=SocialPost::firstOrCreate(['title'=>'Discover Dubai with Maestro (Demo)'],['status'=>'draft','created_by'=>$user->id]);$post->variants()->firstOrCreate(['social_account_id'=>$account->id],['body'=>'Your next great drive starts here. Discover Maestro’s demo fleet in Dubai and Abu Dhabi.','link_url'=>config('rental.public_url').'/?utm_source='.$provider.'&utm_medium=organic_social&utm_campaign=dubai-weekend-drives','status'=>'draft']);}
 }
}
