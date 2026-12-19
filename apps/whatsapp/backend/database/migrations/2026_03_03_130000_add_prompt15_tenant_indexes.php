<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndexIfMissing('conversations', 'conversations_tenant_wa_idx', ['tenant_id', 'wa_id']);
        $this->addIndexIfMissing('conversations', 'conversations_tenant_updated_idx', ['tenant_id', 'updated_at']);

        $this->addIndexIfMissing('messages', 'messages_tenant_conversation_created_idx', ['tenant_id', 'conversation_id', 'created_at']);

        // Keep compatibility with live schema differences (`phone` may or may not exist).
        if (Schema::hasColumn('contacts', 'phone')) {
            $this->addIndexIfMissing('contacts', 'contacts_tenant_phone_idx_p15', ['tenant_id', 'phone']);
        }
        if (Schema::hasColumn('contacts', 'phone_e164')) {
            $this->addIndexIfMissing('contacts', 'contacts_tenant_phone_e164_idx_p15', ['tenant_id', 'phone_e164']);
        }
        $this->addIndexIfMissing('contacts', 'contacts_tenant_wa_idx_p15', ['tenant_id', 'wa_id']);

        $this->addIndexIfMissing('crm_leads', 'crm_leads_tenant_stage_idx_p15', ['tenant_id', 'stage_id']);
        $this->addIndexIfMissing('crm_leads', 'crm_leads_tenant_owner_idx_p15', ['tenant_id', 'owner_user_id']);

        $this->addIndexIfMissing('crm_activities', 'crm_activities_tenant_due_idx_p15', ['tenant_id', 'due_at']);
        $this->addIndexIfMissing('crm_activities', 'crm_activities_tenant_assigned_idx_p15', ['tenant_id', 'assigned_user_id']);
    }

    public function down(): void
    {
        $this->dropIndexIfExists('conversations', 'conversations_tenant_wa_idx');
        $this->dropIndexIfExists('conversations', 'conversations_tenant_updated_idx');

        $this->dropIndexIfExists('messages', 'messages_tenant_conversation_created_idx');

        $this->dropIndexIfExists('contacts', 'contacts_tenant_phone_idx_p15');
        $this->dropIndexIfExists('contacts', 'contacts_tenant_phone_e164_idx_p15');
        $this->dropIndexIfExists('contacts', 'contacts_tenant_wa_idx_p15');

        $this->dropIndexIfExists('crm_leads', 'crm_leads_tenant_stage_idx_p15');
        $this->dropIndexIfExists('crm_leads', 'crm_leads_tenant_owner_idx_p15');

        $this->dropIndexIfExists('crm_activities', 'crm_activities_tenant_due_idx_p15');
        $this->dropIndexIfExists('crm_activities', 'crm_activities_tenant_assigned_idx_p15');
    }

    private function addIndexIfMissing(string $table, string $indexName, array $columns): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        foreach ($columns as $column) {
            if (!Schema::hasColumn($table, $column)) {
                return;
            }
        }

        if ($this->indexExists($table, $indexName)) {
            return;
        }

        $columnList = implode(',', array_map(static fn (string $column): string => "`{$column}`", $columns));
        DB::statement(sprintf('ALTER TABLE `%s` ADD INDEX `%s` (%s)', $table, $indexName, $columnList));
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (!Schema::hasTable($table) || !$this->indexExists($table, $indexName)) {
            return;
        }

        DB::statement(sprintf('ALTER TABLE `%s` DROP INDEX `%s`', $table, $indexName));
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $database = DB::getDatabaseName();
        $result = DB::selectOne(
            'SELECT COUNT(1) AS aggregate FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ?',
            [$database, $table, $indexName]
        );

        return (int) ($result->aggregate ?? 0) > 0;
    }
};
