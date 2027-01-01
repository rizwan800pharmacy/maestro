<?php
namespace App\Services;
use App\Models\MaestroCustomerAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
class MaestroPushSender {
 public function __construct(private MaestroFirebaseAuth $auth) {}
 public function send(MaestroCustomerAccount $account,string $title,string $body,array $data=[]):array{return $this->sendAudience('customer',$account->id,$title,$body,$data);}
 public function sendAudience(string $audience,?int $accountId,string $title,string $body,array $data=[]):array {
  $accounts=DB::table('maestro_customer_push_devices')->select('push_token');
  if($audience==='customer')$accounts->where('maestro_customer_account_id',$accountId);
  $guests=DB::table('maestro_guest_push_devices')->select('push_token');
  $query=match($audience){'all'=>$accounts->union($guests),'accounts','customer'=>$accounts->distinct(),'guests'=>$guests->whereNotExists(fn($q)=>$q->selectRaw('1')->from('maestro_customer_push_devices')->whereColumn('maestro_customer_push_devices.push_token','maestro_guest_push_devices.push_token'))->distinct(),default=>throw new \InvalidArgumentException('Invalid audience')};
  $devices=DB::query()->fromSub($query,'devices')->get();
  if($devices->isEmpty())return ['accepted'=>0,'failed'=>0,'devices'=>0];
  $credentials=$this->auth->credentials();$accepted=0;$failed=0;
  foreach($devices as $device){try{
   $message=['token'=>$device->push_token,'notification'=>['title'=>$title,'body'=>$body],'android'=>['notification'=>['channel_id'=>'default']],'apns'=>['payload'=>['aps'=>['sound'=>'default']]]];if($data)$message['data']=$data;
   $response=Http::timeout(15)->withToken($credentials['access_token'])->post('https://fcm.googleapis.com/v1/projects/'.rawurlencode($credentials['project_id']).'/messages:send',['message'=>$message]);
   if($response->successful())$accepted++;else{$failed++;if(collect($response->json('error.details',[]))->contains(fn($detail)=>($detail['errorCode']??'')==='UNREGISTERED')){DB::table('maestro_customer_push_devices')->where('push_token',$device->push_token)->delete();DB::table('maestro_guest_push_devices')->where('token_hash',hash('sha256',$device->push_token))->delete();}}
  }catch(\Throwable $e){$failed++;}}
  return ['accepted'=>$accepted,'failed'=>$failed,'devices'=>$devices->count()];
 }
}
