<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
class MaestroSupportSeeder extends Seeder {
 public function run():void {
  $this->call(PermissionSeeder::class);
  $tenant=DB::table('saas_tenants')->where('is_default',true)->value('id');
  DB::table('saas_tenants')->where('id',$tenant)->update(['name'=>'Maestro Rent a Car','updated_at'=>now()]);
  DB::table('saas_plans')->where('code','legacy-default')->update(['name'=>'Maestro Demo Plan']);
  if (!DB::table('departments')->where('tenant_id',$tenant)->where('slug','emergency')->exists()) $this->call(MaestroRentalDepartmentsSeeder::class);
  $dept=DB::table('departments')->where('tenant_id',$tenant)->whereIn('slug',['sales','rental-sales'])->value('id');
  if(!DB::table('users')->where('email','demo@maestro.local')->exists())DB::table('users')->insert(['tenant_id'=>$tenant,'email'=>'demo@maestro.local','name'=>'Maestro Demo Manager','password'=>Hash::make(env('DEMO_ADMIN_PASSWORD', \Illuminate\Support\Str::random(40))),'department_id'=>$dept,'is_admin'=>true,'is_super_admin'=>true,'presence'=>'online','last_seen_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
  $user=DB::table('users')->where('email','demo@maestro.local')->value('id');
  if (!filter_var(env('MAESTRO_SEED_DEMO_CONVERSATIONS', true), FILTER_VALIDATE_BOOLEAN)) return;
  $people=[['Sofia Martinez (Demo)','971500000101','Hello! I am visiting Dubai and would like a BMW for a few days. Could you share the options?'],['Ahmed Al Mansouri (Demo)','971500000102','Hi Maestro, can you check the return date for my Nissan Patrol rental?'],['Emma Wilson (Demo)','971500000103','I would like a sports car for a weekend in Dubai. What is available?'],['Daniel Chen (Demo)','971500000104','We need a weekly sedan rental for a corporate guest in Abu Dhabi.']];
  foreach($people as $i=>[$name,$phone,$text]){
   $contact=DB::table('contacts')->where('tenant_id',$tenant)->where('wa_id',$phone)->first();
   if(!$contact){$cid=DB::table('contacts')->insertGetId(['tenant_id'=>$tenant,'wa_id'=>$phone,'phone_e164'=>$phone,'name'=>$name,'locale'=>'en','created_at'=>now(),'updated_at'=>now()]);}else{$cid=$contact->id;}
   if(DB::table('conversations')->where('tenant_id',$tenant)->where('contact_id',$cid)->exists())continue;
   $time=now()->subMinutes(10+$i*7);
   $conv=DB::table('conversations')->insertGetId(['tenant_id'=>$tenant,'contact_id'=>$cid,'department_id'=>$dept,'assigned_to'=>$user,'status'=>'open','priority'=>$i===2?'high':'normal','unread_count'=>1,'last_message_at'=>$time,'last_customer_message_at'=>$time,'session_expires_at'=>now()->addHours(23),'created_at'=>$time,'updated_at'=>$time]);
   DB::table('messages')->insert(['id'=>(string)Str::ulid(),'tenant_id'=>$tenant,'conversation_id'=>$conv,'direction'=>'in','type'=>'text','body'=>$text,'send_status'=>'read','created_at'=>$time,'updated_at'=>$time]);
   DB::table('messages')->insert(['id'=>(string)Str::ulid(),'tenant_id'=>$tenant,'conversation_id'=>$conv,'direction'=>'out','type'=>'text','body'=>'Welcome to Maestro Rent a Car! I can help you find your next drive. Please share your pick-up date, return date and preferred branch. (Demo conversation)','send_status'=>'sent','metadata'=>json_encode(['demo'=>true]),'created_at'=>$time->copy()->addMinute(),'updated_at'=>$time->copy()->addMinute()]);
  }
 }
}
