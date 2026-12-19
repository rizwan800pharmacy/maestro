<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $organizationId = DB::table('organizations')->where('type', 'platform')->value('id');
        if (! $organizationId) return;
        $keys = ['whatsapp.ask_language', 'logisti.lookup_contact', 'whatsapp.ask_department', 'ai.collect_requirements', 'warehouse.match', 'crm.create_lead', 'warehouse.create_share_link', 'department.handoff'];
        DB::table('automation_workflows')->insertOrIgnore(['organization_id' => $organizationId, 'name' => 'Sales warehouse intake', 'slug' => 'sales-warehouse-intake', 'description' => 'Collect warehouse requirements, send selected options and track visits.', 'status' => 'active', 'trigger_type' => 'inbox.message.received', 'definition' => json_encode(['nodes' => array_map(fn ($key) => ['key' => $key], $keys), 'edges' => []], JSON_THROW_ON_ERROR), 'department_keys' => json_encode(['sales']), 'created_at' => now(), 'updated_at' => now()]);
    }
    public function down(): void
    {
        // Preserve workflow records and run history on rollback.
    }
};
