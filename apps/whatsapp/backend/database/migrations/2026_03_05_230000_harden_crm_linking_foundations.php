<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('crm_activities')) {
            Schema::table('crm_activities', function (Blueprint $table) {
                if (!Schema::hasColumn('crm_activities', 'conversation_id')) {
                    $table->unsignedBigInteger('conversation_id')->nullable()->after('lead_id');
                }
                if (!Schema::hasColumn('crm_activities', 'order_id')) {
                    $table->unsignedBigInteger('order_id')->nullable()->after('conversation_id');
                }
            });

            if (!$this->foreignKeyExists('crm_activities', 'crm_activities_conversation_id_foreign')) {
                DB::statement('ALTER TABLE `crm_activities` ADD CONSTRAINT `crm_activities_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `conversations`(`id`) ON DELETE SET NULL');
            }
            if (!$this->foreignKeyExists('crm_activities', 'crm_activities_order_id_foreign')) {
                DB::statement('ALTER TABLE `crm_activities` ADD CONSTRAINT `crm_activities_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `crm_orders`(`id`) ON DELETE SET NULL');
            }
        }

        $this->addIndexIfMissing('conversations', 'conversations_tenant_contact_status_lastmsg_idx', ['tenant_id', 'contact_id', 'status', 'last_message_at']);
        $this->addIndexIfMissing('crm_leads', 'crm_leads_tenant_contact_stage_idx', ['tenant_id', 'contact_id', 'stage_id']);
        $this->addIndexIfMissing('crm_activities', 'crm_activities_tenant_due_status_idx', ['tenant_id', 'due_at', 'status']);
        $this->addIndexIfMissing('crm_activities', 'crm_activities_tenant_conversation_idx', ['tenant_id', 'conversation_id']);
        $this->addIndexIfMissing('crm_activities', 'crm_activities_tenant_order_idx', ['tenant_id', 'order_id']);
    }

    public function down(): void
    {
        $this->dropIndexIfExists('conversations', 'conversations_tenant_contact_status_lastmsg_idx');
        $this->dropIndexIfExists('crm_leads', 'crm_leads_tenant_contact_stage_idx');
        $this->dropIndexIfExists('crm_activities', 'crm_activities_tenant_due_status_idx');
        $this->dropIndexIfExists('crm_activities', 'crm_activities_tenant_conversation_idx');
        $this->dropIndexIfExists('crm_activities', 'crm_activities_tenant_order_idx');

        if (Schema::hasTable('crm_activities')) {
            if ($this->foreignKeyExists('crm_activities', 'crm_activities_conversation_id_foreign')) {
                DB::statement('ALTER TABLE `crm_activities` DROP FOREIGN KEY `crm_activities_conversation_id_foreign`');
            }
            if ($this->foreignKeyExists('crm_activities', 'crm_activities_order_id_foreign')) {
                DB::statement('ALTER TABLE `crm_activities` DROP FOREIGN KEY `crm_activities_order_id_foreign`');
            }

            Schema::table('crm_activities', function (Blueprint $table) {
                if (Schema::hasColumn('crm_activities', 'conversation_id')) {
                    $table->dropColumn('conversation_id');
                }
                if (Schema::hasColumn('crm_activities', 'order_id')) {
                    $table->dropColumn('order_id');
                }
            });
        }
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

    private function foreignKeyExists(string $table, string $constraintName): bool
    {
        $database = DB::getDatabaseName();
        $result = DB::selectOne(
            'SELECT COUNT(1) AS aggregate FROM information_schema.table_constraints WHERE table_schema = ? AND table_name = ? AND constraint_name = ? AND constraint_type = ?',
            [$database, $table, $constraintName, 'FOREIGN KEY']
        );

        return (int) ($result->aggregate ?? 0) > 0;
    }
};

