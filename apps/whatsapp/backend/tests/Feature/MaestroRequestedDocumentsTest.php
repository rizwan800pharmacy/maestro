<?php
namespace Tests\Feature;
use App\Jobs\DownloadWaMedia;
use App\Models\SaasTenant;
use App\Services\Tenancy\TenantContext;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class MaestroRequestedDocumentsTest extends TestCase {
 use RefreshDatabase;
 public function test_requested_document_is_private_and_sent_to_rental_backend_for_the_sender():void {
  config(['services.rental_document_collection'=>true,'services.logisti.identity_url'=>'http://rental-api','services.logisti.integration_token'=>'test-token']);
  Storage::fake('local');$tenant=SaasTenant::where('is_default',true)->firstOrFail();app(TenantContext::class)->setTenant($tenant);
  $contact=DB::table('contacts')->insertGetId(['tenant_id'=>$tenant->id,'wa_id'=>'971500000999','phone_e164'=>'971500000999','name'=>'Example','created_at'=>now(),'updated_at'=>now()]);
  $conv=DB::table('conversations')->insertGetId(['tenant_id'=>$tenant->id,'contact_id'=>$contact,'status'=>'open','created_at'=>now(),'updated_at'=>now()]);
  DB::table('rental_document_requests')->insert(['tenant_id'=>$tenant->id,'conversation_id'=>$conv,'requested_documents'=>'[]','expires_at'=>now()->addDay(),'created_at'=>now()->subMinute(),'updated_at'=>now()]);
  $id=(string)\Illuminate\Support\Str::ulid();DB::table('messages')->insert(['id'=>$id,'tenant_id'=>$tenant->id,'conversation_id'=>$conv,'direction'=>'in','type'=>'document','created_at'=>now(),'updated_at'=>now()]);
  $wa=\Mockery::mock(WhatsAppService::class);$wa->shouldReceive('getMediaUrl')->once()->andReturn('https://example.test/media');$wa->shouldReceive('downloadToStorage')->once()->withArgs(function($url,$disk,$path){$this->assertSame('local',$disk);Storage::disk($disk)->put($path,'%PDF-1.4 test');return true;})->andReturn(['bytes'=>13,'mime'=>'application/pdf','sha256'=>'hash']);$this->app->instance(WhatsAppService::class,$wa);
  Http::fake(['http://rental-api/api/v1/rental/support/documents'=>function($request) use($tenant,$id) { $this->assertStringContainsString('971500000999',$request->body());$this->assertStringContainsString('whatsapp:'.$tenant->id.':'.$id,$request->body()); return Http::response(['data'=>['public_id'=>'test']],201); }]);
  app()->call([new DownloadWaMedia($id,'media-id','document','licence.pdf'),'handle']);
  $this->assertDatabaseHas('media',['message_id'=>$id,'storage_disk'=>'local']);Http::assertSent(fn($request)=>$request->url()==='http://rental-api/api/v1/rental/support/documents');
 }
}
