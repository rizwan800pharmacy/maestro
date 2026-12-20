<?php
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\{PlatformSetting,RentalLocation};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RentalDeliveryFeeController extends Controller
{
    public function index() {
        return response()->json(['data'=>PlatformSetting::where('group','rental')->where('key','delivery_fees')->first()?->value ?? []]);
    }
    public function update(Request $request) {
        $data=$request->validate([
            'rules'=>['required','array','max:100'],
            'rules.*.branch_id'=>['required','string','distinct',Rule::exists('rental_locations','public_id')->where('active',true)],
            'rules.*.hotel.amount'=>['nullable','numeric','decimal:0,2','between:0,99999999.99'],
            'rules.*.hotel.waive_minimum_days'=>['nullable','integer','between:1,366'],
            'rules.*.airport.amount'=>['nullable','numeric','decimal:0,2','between:0,99999999.99'],
            'rules.*.airport.waive_minimum_days'=>['nullable','integer','between:1,366'],
        ]);
        $rules=[];
        foreach($data['rules'] as $row){
            $branch=RentalLocation::where('public_id',$row['branch_id'])->where('active',true)->firstOrFail();
            foreach(['hotel','airport'] as $kind){$item=$row[$kind]??[];if(array_key_exists('amount',$item)&&$item['amount']!==null)$rules[$branch->name][$kind]=['amount'=>(float)$item['amount'],'waive_minimum_days'=>$item['waive_minimum_days']??null];}
        }
        DB::transaction(function()use($request,$rules){
            PlatformSetting::updateOrCreate(['group'=>'rental','key'=>'delivery_fees'],['value'=>$rules,'updated_by'=>$request->user()->id]);
            DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>'rental.delivery_fees.updated','resource_type'=>'rental_settings','resource_id'=>'delivery_fees','after'=>json_encode($rules),'request_id'=>$request->header('X-Request-ID'),'ip_address'=>$request->ip(),'created_at'=>now()]);
        });
        return response()->json(['data'=>$rules]);
    }
}
