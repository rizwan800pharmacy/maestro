<?php
namespace Tests\Feature;
use App\Http\Controllers\WaSendController;
use App\Models\SaasTenant;
use App\Services\Tenancy\TenantContext;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Database\Seeders\MaestroRentalDepartmentsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class MaestroDepartmentMenuTest extends TestCase {
 use RefreshDatabase;
 public function test_arabic_menu_includes_open_departments_even_when_agents_are_offline():void {
  Carbon::setTestNow(Carbon::parse('2026-12-15 11:00:00','Asia/Dubai'));
  $this->seed(MaestroRentalDepartmentsSeeder::class);
  $tenant=SaasTenant::where('is_default',true)->firstOrFail();app(TenantContext::class)->setTenant($tenant);
  $id=DB::table('contacts')->insertGetId(['tenant_id'=>$tenant->id,'wa_id'=>'971500000999','phone_e164'=>'971500000999','name'=>'Demo','created_at'=>now(),'updated_at'=>now()]);
  $conv=DB::table('conversations')->insertGetId(['tenant_id'=>$tenant->id,'contact_id'=>$id,'status'=>'open','conversation_language'=>'ar','created_at'=>now(),'updated_at'=>now()]);
  $wa=\Mockery::mock(WhatsAppService::class);$wa->shouldReceive('sendInteractiveList')->once()->withArgs(function($to,$sections,$body){$titles=array_column($sections[0]['rows'],'title');$this->assertCount(6,$titles);$this->assertContains('الطوارئ',$titles);$this->assertContains('المبيعات',$titles);$this->assertStringContainsString('مايسترو',$body);foreach($titles as $title)$this->assertTrue(mb_check_encoding($title,'UTF-8'));return true;})->andReturn(['messages'=>[['id'=>'demo-menu-id']]]);$this->app->instance(WhatsAppService::class,$wa);
  $response=app(WaSendController::class)->interactiveListAuto(new Request(['conversation_id'=>$conv]));$this->assertSame(200,$response->getStatusCode());Carbon::setTestNow();
 }
}
