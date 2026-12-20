<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use Illuminate\Http\Request;
class HomepageSettingsController extends Controller {
 private const SECTIONS=['hero','search','brands','fleet','collections','experience','process','monthly','locations','reviews','faq'];
 public function index(){ $saved=PlatformSetting::where('group','website')->where('key','homepage_sections')->first()?->value ?? []; return response()->json(['data'=>array_replace(array_fill_keys(self::SECTIONS,true),array_intersect_key($saved,array_flip(self::SECTIONS)))]); }
 public function design(){ $design=PlatformSetting::where('group','website')->where('key','homepage_design')->first()?->value['design']??'cinematic';return response()->json(['data'=>['design'=>in_array($design,['classic','cinematic'],true)?$design:'cinematic']]); }
 public function updateDesign(Request $request){$data=$request->validate(['design'=>['required',\Illuminate\Validation\Rule::in(['classic','cinematic'])]]);PlatformSetting::updateOrCreate(['group'=>'website','key'=>'homepage_design'],['value'=>$data,'updated_by'=>$request->user()->id]);return $this->design();}
 public function featuredSettings(){return response()->json(['data'=>array_replace(['enabled'=>false,'vehicle_id'=>null],PlatformSetting::where('group','website')->where('key','homepage_featured_vehicle')->first()?->value??[])]);}
 public function featured(){ $setting=PlatformSetting::where('group','website')->where('key','homepage_featured_vehicle')->first()?->value??[];if(!($setting['enabled']??false)||empty($setting['vehicle_id']))return response()->json(['data'=>null]);$v=\App\Models\RentalVehicle::where('public_id',$setting['vehicle_id'])->where('status','available')->first();if(!$v)return response()->json(['data'=>null]);return response()->json(['data'=>$v->only(['public_id','name','brand','year','category','branch','seats','transmission','daily_rate','daily_km','image_url','image_gallery','video_url'])]); }
 public function updateFeatured(Request $request){$data=$request->validate(['enabled'=>['required','boolean'],'vehicle_id'=>['nullable','required_if:enabled,true','string',\Illuminate\Validation\Rule::exists('rental_vehicles','public_id')->where('status','available')]]);$data['vehicle_id']=$data['vehicle_id']??null;PlatformSetting::updateOrCreate(['group'=>'website','key'=>'homepage_featured_vehicle'],['value'=>$data,'updated_by'=>$request->user()->id]);return $this->featuredSettings();}
 public function update(Request $request){ $rules=['sections'=>['required','array']];foreach(self::SECTIONS as $key)$rules['sections.'.$key]=['required','boolean'];$data=$request->validate($rules);$value=array_intersect_key($data['sections'],array_flip(self::SECTIONS));PlatformSetting::updateOrCreate(['group'=>'website','key'=>'homepage_sections'],['value'=>$value,'updated_by'=>$request->user()->id]);return $this->index(); }
}
