<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class WhatsAppSettingsController extends Controller {
 public function update(Request $request){
  $input=$request->validate(['phone'=>['present','nullable','string','max:30','regex:/^\+?[0-9 ()-]*$/']]);
  $phone=preg_replace('/\D+/','',(string)($input['phone']??''));
  if($phone!==''&&!preg_match('/^[1-9][0-9]{7,14}$/',$phone))throw \Illuminate\Validation\ValidationException::withMessages(['phone'=>'Enter a valid number with country code, or leave it empty to hide the button.']);
  DB::transaction(function()use($request,$phone){$setting=PlatformSetting::where('group','integrations')->where('key','channels')->lockForUpdate()->first();$value=$setting?->value??[];$value['whatsapp_business_phone']=$phone;PlatformSetting::updateOrCreate(['group'=>'integrations','key'=>'channels'],['value'=>$value,'updated_by'=>$request->user()->id]);});
  return response()->json(['data'=>['phone'=>$phone?:null]])->header('Cache-Control','no-store');
 }
}
