<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class MaestroSupportSettings {
 public static function defaults():array {return ['enabled'=>true,'language_prompt'=>'Welcome to Maestro Rent a Car. Please select your language / أهلاً بك في مايسترو لتأجير السيارات، يرجى اختيار اللغة','menu_en'=>'Welcome to Maestro Rent a Car. Please choose a department so our team can help you.','menu_ar'=>'أهلاً بك في مايسترو لتأجير السيارات. يرجى اختيار القسم المناسب لمساعدتك.','closed_en'=>'This department is currently closed. Please choose another department or contact Emergency.','closed_ar'=>'هذا القسم مغلق حالياً. يرجى اختيار قسم آخر أو التواصل مع قسم الطوارئ.'];}
 public static function forTenant(int $id):array { $row=DB::table('maestro_support_settings')->where('tenant_id',$id)->first();return $row ? array_merge(self::defaults(),(array)$row) : self::defaults(); }
}
