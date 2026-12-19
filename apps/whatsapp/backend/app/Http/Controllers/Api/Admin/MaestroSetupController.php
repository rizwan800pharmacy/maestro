<?php
namespace App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Services\MaestroSupportSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class MaestroSetupController extends Controller {
 private function tenant(Request $r):int { $id=(int)$r->user()->tenant_id;abort_unless($id>0,403);return $id; }
 public function show(Request $r) { $id=$this->tenant($r);return response()->json(['data'=>['settings'=>MaestroSupportSettings::forTenant($id),'departments'=>Department::withoutGlobalScope('tenant')->where('tenant_id',$id)->whereIn('slug',['emergency','sales','fine-inquiry','accounts-payments','general-inquiry','promotions-offers'])->orderBy('id')->get()]]); }
 public function update(Request $r) {
  $id=$this->tenant($r);$d=$r->validate(['settings.enabled'=>['required','boolean'],'settings.language_prompt'=>['required','string','max:1024'],'settings.menu_en'=>['required','string','max:1024'],'settings.menu_ar'=>['required','string','max:1024'],'settings.closed_en'=>['required','string','max:1000'],'settings.closed_ar'=>['required','string','max:1000'],'departments'=>['required','array','size:6'],'departments.*.id'=>['required','integer','distinct'],'departments.*.name'=>['required','string','max:24'],'departments.*.name_ar'=>['required','string','max:24'],'departments.*.is_active'=>['required','boolean'],'departments.*.timezone'=>['required','timezone'],'departments.*.working_hours'=>['required','array'],'departments.*.date_overrides'=>['nullable','array']]);
  $slugs=['emergency','sales','fine-inquiry','accounts-payments','general-inquiry','promotions-offers'];$days=['mon','tue','wed','thu','fri','sat','sun'];
  DB::transaction(function()use($d,$id,$slugs,$days){
   foreach($d['departments'] as $item){$dept=Department::withoutGlobalScope('tenant')->where('tenant_id',$id)->whereIn('slug',$slugs)->whereKey($item['id'])->firstOrFail();$daysData=$item['working_hours'];if(array_diff(array_keys($daysData),$days))throw ValidationException::withMessages(['departments'=>'Invalid weekday.']);foreach($days as $day) $this->validateWindows($daysData[$day]??[]);foreach(($item['date_overrides']??[]) as $date=>$windows){$parsed=\DateTimeImmutable::createFromFormat('!Y-m-d',(string)$date);if(!$parsed || $parsed->format('Y-m-d')!==$date)throw ValidationException::withMessages(['departments'=>'Invalid override date.']);$this->validateWindows($windows);}$dept->update(['name'=>$item['name'],'name_ar'=>$item['name_ar'],'is_active'=>$item['is_active'],'timezone'=>$item['timezone'],'working_hours'=>$daysData,'date_overrides'=>$item['date_overrides']??[]]);}
   DB::table('maestro_support_settings')->updateOrInsert(['tenant_id'=>$id],array_merge($d['settings'],['updated_at'=>now()]));
  });return $this->show($r);
 }
 private function validateWindows(mixed $windows):void {if(!is_array($windows)||count($windows)>3)throw ValidationException::withMessages(['departments'=>'Each day must have up to three time windows.']);foreach($windows as $w)if(!is_array($w)||!is_string($w['start']??null)||!is_string($w['end']??null)||!preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/',$w['start']??'')||!preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/',$w['end']??''))throw ValidationException::withMessages(['departments'=>'Enter valid opening and closing times.']);}
}
