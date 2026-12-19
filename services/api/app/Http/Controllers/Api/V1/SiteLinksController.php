<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
class SiteLinksController extends Controller {
 private const NETWORKS=['facebook'=>['facebook.com','fb.com'],'instagram'=>['instagram.com'],'linkedin'=>['linkedin.com'],'tiktok'=>['tiktok.com']];
 public function index(){return response()->json(['data'=>array_replace(array_fill_keys(array_keys(self::NETWORKS),null),PlatformSetting::where('group','website')->where('key','social_profiles')->first()?->value??[])]);}
 public function update(Request $request){$rules=['profiles'=>['required','array']];foreach(self::NETWORKS as $key=>$hosts)$rules['profiles.'.$key]=['nullable','url:https','max:500'];$data=$request->validate($rules);$values=[];foreach(self::NETWORKS as $name=>$hosts){$url=$data['profiles'][$name]??null;if($url){$host=strtolower((string)parse_url($url,PHP_URL_HOST));if(!collect($hosts)->contains(fn($allowed)=>$host===$allowed||str_ends_with($host,'.'.$allowed)))throw ValidationException::withMessages(["profiles.$name"=>'Use an official '.$name.' profile URL.']);}$values[$name]=$url;}PlatformSetting::updateOrCreate(['group'=>'website','key'=>'social_profiles'],['value'=>$values,'updated_by'=>$request->user()->id]);return $this->index();}
}
