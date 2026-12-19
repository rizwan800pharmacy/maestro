<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void { $tenant=DB::table('saas_tenants')->where('is_default',1)->value('id');if($tenant) { DB::table('saas_tenant_feature_overrides')->updateOrInsert(['tenant_id'=>$tenant,'feature_key'=>'PERSONAL_NUMBER_BRIDGE'],['enabled'=>1,'updated_at'=>now(),'created_at'=>now()]); app(\App\Services\FeatureGate::class)->invalidateTenantCache((int)$tenant); } }
 public function down():void { $tenant=DB::table('saas_tenants')->where('is_default',1)->value('id');if($tenant) DB::table('saas_tenant_feature_overrides')->where('tenant_id',$tenant)->where('feature_key','PERSONAL_NUMBER_BRIDGE')->delete(); }
};
