<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\RentalCustomer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
class RentalDocumentController extends Controller {
 private function integration(Request $r): void { $token=(string)config('services.support.integration_token');abort_unless($token!=='' && hash_equals($token,(string)$r->header('X-Support-Integration-Token')),401); }
 public function index(RentalCustomer $customer) { return response()->json(['data'=>DB::table('rental_customer_documents')->where('rental_customer_id',$customer->id)->orderByDesc('id')->get(['public_id','name','mime','size','created_at'])]); }
 public function store(Request $r,RentalCustomer $customer) { $data=$r->validate(['document'=>['required','file','mimes:pdf,jpg,jpeg,png','max:10240'],'name'=>['required','string','max:160']]);$file=$data['document'];$path=$file->store('rental-customer-documents','local');abort_unless($path,500,'Could not store document.');try{$id=(string)Str::ulid();DB::table('rental_customer_documents')->insert(['public_id'=>$id,'rental_customer_id'=>$customer->id,'name'=>$data['name'],'path'=>$path,'mime'=>$file->getMimeType(),'size'=>$file->getSize(),'created_at'=>now(),'updated_at'=>now()]);}catch(\Throwable $e){Storage::disk('local')->delete($path);throw $e;}return response()->json(['data'=>['public_id'=>$id,'name'=>$data['name']]],201); }
 private function downloadFor($doc) { abort_unless($doc && Storage::disk('local')->exists($doc->path),404);return Storage::disk('local')->download($doc->path,$doc->name,['Content-Type'=>'application/octet-stream','X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']); }
 public function download(RentalCustomer $customer,string $document) { return $this->downloadFor(DB::table('rental_customer_documents')->where('rental_customer_id',$customer->id)->where('public_id',$document)->first()); }
 public function supportStore(Request $r) {
  $this->integration($r);
  $d=$r->validate(['phone'=>['required','regex:/^\+?[0-9]{8,15}$/'],'customer_name'=>['nullable','string','max:120'],'source_reference'=>['required','string','max:120'],'document'=>['required','file','mimes:pdf,jpg,jpeg,png','max:10240']]);
  if($existing=DB::table('rental_customer_documents')->where('source_reference',$d['source_reference'])->first())return response()->json(['data'=>['public_id'=>$existing->public_id],'duplicate'=>true]);
  $phone=ltrim($d['phone'],'+');
  $customer=DB::transaction(function()use($phone,$d){
   if(DB::getDriverName()==='pgsql') DB::select('select pg_advisory_xact_lock(?)',[(int)crc32('rental-phone:'.$phone)]);
   $customers=RentalCustomer::where('testing',false)->whereIn('phone',[$phone,'+'.$phone])->limit(2)->get();
   abort_if($customers->count()>1,409,'Multiple customer profiles have this number; staff must resolve the duplicate.');
   return $customers->first() ?: RentalCustomer::create(['phone'=>$phone,'name'=>trim($d['customer_name']??'') ?: 'WhatsApp customer','type'=>'resident','verification_status'=>'pending']);
  });
  $file=$d['document'];$path=$file->store('rental-customer-documents','local');abort_unless($path,500,'Could not store document.');
  try {$id=(string)Str::ulid();DB::table('rental_customer_documents')->insert(['public_id'=>$id,'rental_customer_id'=>$customer->id,'name'=>'WhatsApp document '.now()->format('Y-m-d H:i'),'path'=>$path,'mime'=>$file->getMimeType(),'size'=>$file->getSize(),'source_reference'=>$d['source_reference'],'created_at'=>now(),'updated_at'=>now()]);}
  catch(\Throwable $e){Storage::disk('local')->delete($path);if($existing=DB::table('rental_customer_documents')->where('source_reference',$d['source_reference'])->first())return response()->json(['data'=>['public_id'=>$existing->public_id],'duplicate'=>true]);throw $e;}
  return response()->json(['data'=>['public_id'=>$id]],201);
 }
 public function supportDownload(Request $r,string $document) { $this->integration($r);return $this->downloadFor(DB::table('rental_customer_documents')->where('public_id',$document)->first()); }
}
