<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class MaestroRentalDepartmentsSeeder extends Seeder {
 public function run():void {
  $tenant=DB::table('saas_tenants')->where('is_default',1)->value('id');if(!$tenant)throw new \RuntimeException('Default Maestro tenant is missing.');
  DB::transaction(function()use($tenant){
   $all=['mon','tue','wed','thu','fri','sat','sun'];$regular=array_fill_keys($all,[['start'=>'09:00','end'=>'21:00']]);$around=array_fill_keys($all,[['start'=>'00:00','end'=>'00:00']]);
   DB::table('departments')->where('tenant_id',$tenant)->where('slug','rental-sales')->update(['slug'=>'sales','name'=>'Sales','name_ar'=>'المبيعات','updated_at'=>now()]);
   $items=[['emergency','Emergency','الطوارئ',$around],['sales','Sales','المبيعات',$regular],['fine-inquiry','Fine Inquiry','الاستفسار عن المخالفات',$regular],['accounts-payments','Accounts & Payments','الحسابات والمدفوعات',$regular],['general-inquiry','General Inquiry','استفسارات عامة',$regular],['promotions-offers','Promotions and Offers','العروض والتخفيضات',$regular]];
   foreach($items as [$slug,$name,$ar,$hours]) {
    $existing=DB::table('departments')->where('tenant_id',$tenant)->where('slug',$slug)->first();
    if($existing)DB::table('departments')->where('id',$existing->id)->update(['name'=>$name,'name_ar'=>$ar,'is_active'=>1,'timezone'=>'Asia/Dubai','working_hours'=>json_encode($hours),'date_overrides'=>json_encode(new \stdClass()),'updated_at'=>now()]);
    else DB::table('departments')->insert(['tenant_id'=>$tenant,'name'=>$name,'name_ar'=>$ar,'slug'=>$slug,'is_active'=>1,'timezone'=>'Asia/Dubai','working_hours'=>json_encode($hours),'date_overrides'=>json_encode(new \stdClass()),'created_at'=>now(),'updated_at'=>now()]);
   }
   DB::table('departments')->where('tenant_id',$tenant)->whereNotIn('slug',array_column($items,0))->update(['is_active'=>0,'updated_at'=>now()]);
  });
 }
}
