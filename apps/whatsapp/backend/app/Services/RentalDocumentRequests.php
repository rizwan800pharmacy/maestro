<?php
namespace App\Services;
use App\Models\Conversation;
use Illuminate\Support\Facades\DB;
class RentalDocumentRequests {
 const DEFAULTS=['driving_licence','id_or_passport','visa_if_applicable'];
 public static function text(array $types,string $language):string {
  $labels=$language==='ar' ? ['driving_licence'=>'رخصة القيادة','id_or_passport'=>'الهوية الإماراتية أو جواز السفر','visa_if_applicable'=>'التأشيرة عند الاقتضاء'] : ['driving_licence'=>'driving licence','id_or_passport'=>'Emirates ID or passport','visa_if_applicable'=>'visa where applicable'];
  $list=implode($language==='ar' ? '، ' : ', ',array_map(fn($type)=>$labels[$type],$types));
  return $language==='ar' ? 'لإكمال طلب التأجير، يرجى إرسال المستندات التالية: '.$list.'. يرجى إرسال صور واضحة أو ملفات PDF.' : 'To continue your rental request, please send the following documents: '.$list.'. Clear photos or PDF files are accepted.';
 }
 public static function active(Conversation $conversation):bool {return DB::table('rental_document_requests')->where('tenant_id',$conversation->tenant_id)->where('conversation_id',$conversation->id)->where('expires_at','>',now())->exists();}
 public static function record(Conversation $conversation,array $types):void {DB::table('rental_document_requests')->insert(['tenant_id'=>$conversation->tenant_id,'conversation_id'=>$conversation->id,'requested_documents'=>json_encode($types),'expires_at'=>now()->addDays(7),'created_at'=>now(),'updated_at'=>now()]);}
}
