<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class MaestroGuestPushController extends Controller {
 public function register(Request $request){
  $data=$request->validate(['platform'=>['required',Rule::in(['ios','android'])],'push_token'=>['required','string','min:20','max:4096','regex:/^[A-Za-z0-9:_-]+$/'],'locale'=>['required',Rule::in(['en','ar'])]]);
  if(!DB::table('maestro_customer_push_devices')->where('push_token',$data['push_token'])->exists()) DB::table('maestro_guest_push_devices')->updateOrInsert(['token_hash'=>hash('sha256',$data['push_token'])],[...$data,'last_seen_at'=>now(),'updated_at'=>now(),'created_at'=>now()]);
  return response()->json(['data'=>['registered'=>true]])->header('Cache-Control','private, no-store');
 }
}
