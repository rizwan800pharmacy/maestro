<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
class RentalExtrasController extends Controller {
 public static function items():array{return PlatformSetting::where('group','rental')->where('key','extras')->first()?->value??[];}
 public function publicIndex(){return response()->json(['data'=>array_values(array_filter(self::items(),fn($x)=>$x['active']??false))]);}
 public function index(){return response()->json(['data'=>self::items()]);}
 public function update(Request $request){$d=$request->validate(['items'=>['present','array','max:50'],'items.*.id'=>['nullable','string','size:26','distinct'],'items.*.name'=>['required','string','max:100'],'items.*.name_ar'=>['nullable','string','max:100'],'items.*.amount'=>['required','numeric','decimal:0,2','between:0,999999.99'],'items.*.billing'=>['required',Rule::in(['rental','day'])],'items.*.active'=>['required','boolean']]);
  $items=[];foreach($d['items'] as $x){$items[]=['id'=>$x['id']??(string)Str::ulid(),'name'=>trim($x['name']),'name_ar'=>trim($x['name_ar']??''),'amount'=>(float)$x['amount'],'billing'=>$x['billing'],'active'=>(bool)$x['active']];}
  DB::transaction(function()use($request,$items){PlatformSetting::updateOrCreate(['group'=>'rental','key'=>'extras'],['value'=>$items,'updated_by'=>$request->user()->id]);DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>'rental.extras.updated','resource_type'=>'rental_settings','resource_id'=>'extras','after'=>json_encode($items),'request_id'=>$request->header('X-Request-ID'),'ip_address'=>$request->ip(),'created_at'=>now()]);});return response()->json(['data'=>$items]);
 }
}
