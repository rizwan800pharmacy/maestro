<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $tenantId = (int) (DB::table('saas_tenants')->where('is_default', 1)->value('id') ?? 1);
        $contactIds = DB::table('contacts')
            ->where('tenant_id', $tenantId)
            ->where('source_id', 'logisti-meta-demo-customer')
            ->pluck('id');

        if ($contactIds->isEmpty()) {
            return;
        }

        $conversationIds = DB::table('conversations')->whereIn('contact_id', $contactIds)->pluck('id');
        if ($conversationIds->isNotEmpty()) {
            DB::table('messages')->whereIn('conversation_id', $conversationIds)->delete();
            DB::table('conversations')->whereIn('id', $conversationIds)->delete();
        }
        DB::table('contacts')->whereIn('id', $contactIds)->delete();
    }

    public function down(): void
    {
        // Demo conversations are intentionally not restored.
    }
};
