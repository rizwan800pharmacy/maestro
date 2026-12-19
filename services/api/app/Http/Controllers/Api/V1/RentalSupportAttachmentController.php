<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\RentalSupportRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RentalSupportAttachmentController extends Controller {
 public function index(RentalSupportRequest $supportRequest) {
  return response()->json(['data'=>DB::table('rental_support_attachments')->where('rental_support_request_id',$supportRequest->id)->orderBy('id')->get(['public_id','label','mime','size','created_at'])]);
 }
 public function store(Request $request,RentalSupportRequest $supportRequest) {
  $data=$request->validate(['attachment'=>['required','file','mimes:pdf,jpg,jpeg,png,webp','max:10240'],'label'=>['required','string','max:120']]);$path=null;
  try {$result=DB::transaction(function()use($request,$supportRequest,$data,&$path){
   $item=RentalSupportRequest::whereKey($supportRequest->id)->lockForUpdate()->firstOrFail();
   if(DB::table('rental_support_attachments')->where('rental_support_request_id',$item->id)->count()>=10)throw ValidationException::withMessages(['attachment'=>'A support request can have at most 10 attachments.']);
   $file=$data['attachment'];$path=$file->store('support-requests','rental_inspections');abort_unless($path,500,'Could not store attachment.');$id=(string)Str::ulid();
   DB::table('rental_support_attachments')->insert(['public_id'=>$id,'rental_support_request_id'=>$item->id,'label'=>$data['label'],'path'=>$path,'mime'=>$file->getMimeType(),'size'=>$file->getSize(),'uploaded_by'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);
   DB::table('audit_logs')->insert(['actor_id'=>$request->user()->id,'organization_id'=>$request->attributes->get('organization')->id,'action'=>'rental.support_attachment.uploaded','resource_type'=>'rental_support_request','resource_id'=>$item->public_id,'after'=>json_encode(['attachment_id'=>$id]),'request_id'=>$request->header('X-Request-ID'),'ip_address'=>$request->ip(),'created_at'=>now()]);
   return ['public_id'=>$id,'label'=>$data['label'],'mime'=>$file->getMimeType(),'size'=>$file->getSize()];
  });}catch(\Throwable $e){if($path)Storage::disk('rental_inspections')->delete($path);throw $e;}
  return response()->json(['data'=>$result],201);
 }
 public function download(RentalSupportRequest $supportRequest,string $attachment) {
  $item=DB::table('rental_support_attachments')->where('rental_support_request_id',$supportRequest->id)->where('public_id',$attachment)->first();abort_unless($item && Storage::disk('rental_inspections')->exists($item->path),404);
  $extension=match($item->mime){'application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp',default=>'bin'};
  return Storage::disk('rental_inspections')->download($item->path,'support-'.$item->public_id.'.'.$extension,['Content-Type'=>'application/octet-stream','X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);
 }
}
