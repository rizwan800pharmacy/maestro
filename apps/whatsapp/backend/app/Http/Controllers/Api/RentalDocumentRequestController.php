<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Http\Controllers\WaSendController;
use App\Models\Conversation;
use App\Services\RentalDocumentRequests;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class RentalDocumentRequestController extends Controller {
 private function conversation(Request $request,int $id): Conversation {
  $tenant=(int)($request->user()?->tenant_id ?? 0);abort_unless($tenant,403);
  return Conversation::withoutGlobalScope('tenant')->where('tenant_id',$tenant)->findOrFail($id);
 }
 public function show(Request $request,int $conversation) {
  $conv=$this->conversation($request,$conversation);
  $row=\Illuminate\Support\Facades\DB::table('rental_document_requests')->where('tenant_id',$conv->tenant_id)->where('conversation_id',$conv->id)->where('expires_at','>',now())->orderByDesc('id')->first();
  return response()->json(['data'=>$row ? ['active'=>true,'expires_at'=>$row->expires_at] : ['active'=>false]]);
 }
 public function stop(Request $request,int $conversation) {
  $conv=$this->conversation($request,$conversation);
  \Illuminate\Support\Facades\DB::table('rental_document_requests')->where('tenant_id',$conv->tenant_id)->where('conversation_id',$conv->id)->where('expires_at','>',now())->update(['expires_at'=>now()->subSecond(),'updated_at'=>now()]);
  return response()->json(['ok'=>true]);
 }
 public function store(Request $request,int $conversation) {
  $d=$request->validate(['documents'=>['required','array','min:1','max:3'],'documents.*'=>['required','distinct',Rule::in(RentalDocumentRequests::DEFAULTS)]]);
  $conv=$this->conversation($request,$conversation);
  abort_if(in_array($conv->status,['resolve','resolved','close','closed'],true),422,'Open this conversation before requesting documents.');
  $text=RentalDocumentRequests::text($d['documents'],$conv->conversation_language ?: 'en');
  $send=new Request(['conversation_id'=>$conv->id,'text'=>$text]);$send->setUserResolver(fn()=>$request->user());
  $response=app(WaSendController::class)->text($send);
  RentalDocumentRequests::record($conv,$d['documents']);
  return response()->json(['ok'=>true,'expires_at'=>now()->addDays(7)->toIso8601String(),'message_id'=>data_get($response->getData(true),'message_id')]);
 }
}
