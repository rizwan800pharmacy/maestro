<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\{OtpChallenge,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MaestroDemoAuthController extends Controller {
 private function enabled():void {abort_unless(app()->environment(['local','testing'])&&!config('rental.secure_otp'),404);}
 public function request(Request $r){
  $this->enabled();$d=$r->validate(['channel'=>['required',Rule::in(['email','phone'])],'identifier'=>['required','string','max:255'],'name'=>['required','string','max:120']]);
  $id=trim($d['identifier']);if($d['channel']==='email'){$id=mb_strtolower($id);if(!filter_var($id,FILTER_VALIDATE_EMAIL))throw ValidationException::withMessages(['identifier'=>'Enter a valid email address.']);}else{if(!preg_match('/^\+?[0-9 ().-]+$/D',$id))throw ValidationException::withMessages(['identifier'=>'Enter a valid mobile number.']);$id=preg_replace('/\D/','',$id);if(!preg_match('/^[1-9][0-9]{7,14}$/D',$id))throw ValidationException::withMessages(['identifier'=>'Include a valid country code.']);}
  $key='maestro-demo:'.$d['channel'].':'.hash('sha256',$id);$code=(string)random_int(100000,999999);
  $challenge=OtpChallenge::create(['purpose'=>'login','channel'=>$d['channel'],'identifier'=>$key,'code_hash'=>Hash::make($code),'payload'=>['scope'=>'maestro_local_demo','name'=>$d['name']],'expires_at'=>now()->addMinutes(10)]);
  return response()->json(['data'=>['challenge_id'=>$challenge->id,'development_code'=>$code,'expires_in'=>600,'notice'=>'Local demo code. Contact ownership is not verified.']],201);
 }
 public function verify(Request $r){
  $this->enabled();$d=$r->validate(['challenge_id'=>['required','string','size:26'],'code'=>['required','digits:6']]);
  $result=DB::transaction(function()use($d){$c=OtpChallenge::whereKey($d['challenge_id'])->lockForUpdate()->firstOrFail();if(($c->payload['scope']??null)!=='maestro_local_demo'||$c->consumed_at||$c->expires_at->isPast()||$c->attempts>=5)return null;$c->increment('attempts');if(!Hash::check($d['code'],$c->code_hash))return null;$c->update(['consumed_at'=>now()]);
   $email='demo-'.substr(hash('sha256',$c->identifier),0,40).'@maestro-demo.invalid';$user=User::firstOrCreate(['email'=>$email],['name'=>$c->payload['name'],'password'=>Str::random(48),'locale'=>'en','timezone'=>'Asia/Dubai']);$token=$user->createToken('maestro-local-demo',['maestro:demo'],now()->addHours(4));return ['token'=>$token->plainTextToken,'name'=>$user->name];});
  if(!$result)throw ValidationException::withMessages(['code'=>'The code is incorrect or expired.']);
  return response()->json(['data'=>[...$result,'demo'=>true]]);
 }
 public function me(Request $r){$this->enabled();abort_unless($r->user()->currentAccessToken()?->can('maestro:demo')&&str_ends_with($r->user()->email,'@maestro-demo.invalid'),403);return response()->json(['data'=>['name'=>$r->user()->name,'demo'=>true]]);}
 public function logout(Request $r){$this->enabled();abort_unless($r->user()->currentAccessToken()?->can('maestro:demo')&&str_ends_with($r->user()->email,'@maestro-demo.invalid'),403);$r->user()->currentAccessToken()->delete();return response()->noContent();}
}
