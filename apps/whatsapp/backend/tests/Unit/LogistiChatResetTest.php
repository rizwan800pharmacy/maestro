<?php
namespace Tests\Unit;
use App\Http\Controllers\Api\Internal\LogistiChatResetController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
class LogistiChatResetTest extends TestCase
{
    public function test_reset_is_tenant_scoped_and_keeps_other_contacts_and_non_chat_leads(): void
    {
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        config()->set('services.logisti.integration_token', 'secret');
        DB::purge('sqlite');
        foreach (['saas_tenants'=>['is_default','db_mode'], 'contacts'=>['tenant_id','phone_e164','wa_id'], 'conversations'=>['tenant_id','contact_id'], 'messages'=>['conversation_id'], 'whatsapp_intake_workflow_states'=>['tenant_id','conversation_id'], 'crm_timeline_events'=>['tenant_id','contact_id','type','payload_json'], 'crm_leads'=>['tenant_id','contact_id','title'], 'crm_activities'=>['tenant_id','lead_id']] as $table=>$fields) {
            Schema::create($table, function (Blueprint $b) use ($fields) { $b->increments('id'); foreach ($fields as $field) $b->string($field)->nullable(); });
        }
        DB::table('saas_tenants')->insert(['id'=>1,'is_default'=>1,'db_mode'=>'shared']);
        DB::table('contacts')->insert([['id'=>1,'tenant_id'=>1,'phone_e164'=>'+971 54 580 5303'],['id'=>2,'tenant_id'=>2,'phone_e164'=>'+971545805303'],['id'=>3,'tenant_id'=>1,'phone_e164'=>'+971500000000']]);
        DB::table('conversations')->insert([['id'=>1,'tenant_id'=>1,'contact_id'=>1],['id'=>2,'tenant_id'=>2,'contact_id'=>2],['id'=>3,'tenant_id'=>1,'contact_id'=>3]]);
        DB::table('crm_leads')->insert([['id'=>1,'tenant_id'=>1,'contact_id'=>1,'title'=>'WhatsApp Lead - Demo'],['id'=>2,'tenant_id'=>1,'contact_id'=>1,'title'=>'Website opportunity'],['id'=>3,'tenant_id'=>2,'contact_id'=>2,'title'=>'WhatsApp Lead - Other tenant']]);
        DB::table('whatsapp_intake_workflow_states')->insert(['tenant_id'=>1,'conversation_id'=>1]);
        $request = Request::create('/api/internal/logisti/clear-customer-chat','POST',['phone'=>'+971545805303'],[],[],['HTTP_X_SUPPORT_INTEGRATION_TOKEN'=>'secret']);
        $result = (new LogistiChatResetController())($request)->getData(true);
        $this->assertSame(1, $result['data']['conversations']);
        $this->assertSame(1, $result['data']['pipeline_leads']);
        $this->assertFalse(DB::table('conversations')->where('id',1)->exists());
        $this->assertTrue(DB::table('conversations')->whereIn('id',[2,3])->count() === 2);
        $this->assertTrue(DB::table('crm_leads')->whereIn('id',[2,3])->count() === 2);
        $this->assertTrue(DB::table('contacts')->where('id',1)->exists());
    }
}
