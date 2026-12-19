<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CrmFoundationsSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_tables_include_tenant_id_column(): void
    {
        $tables = [
            'contacts',
            'conversations',
            'messages',
            'crm_leads',
            'crm_activities',
            'crm_timeline_events',
            'crm_orders',
            'crm_order_import_rows',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(
                Schema::hasColumn($table, 'tenant_id'),
                "Expected {$table}.tenant_id to exist"
            );
        }
    }

    public function test_conversations_contact_foreign_key_exists(): void
    {
        $database = DB::getDatabaseName();
        $row = DB::selectOne(
            'SELECT COUNT(1) AS aggregate
             FROM information_schema.key_column_usage
             WHERE table_schema = ?
               AND table_name = ?
               AND column_name = ?
               AND referenced_table_name = ?
               AND referenced_column_name = ?',
            [$database, 'conversations', 'contact_id', 'contacts', 'id']
        );

        $this->assertGreaterThan(0, (int) ($row->aggregate ?? 0));
    }

    public function test_required_crm_indexes_exist(): void
    {
        $this->assertIndexExists('conversations', 'conversations_tenant_contact_status_lastmsg_idx');
        $this->assertIndexExists('crm_leads', 'crm_leads_tenant_contact_stage_idx');
        $this->assertIndexExists('crm_activities', 'crm_activities_tenant_due_status_idx');
        $this->assertIndexExists('crm_timeline_events', 'crm_timeline_tenant_contact_occurred_idx');
    }

    public function test_query_plans_have_index_candidates_for_core_crm_reads(): void
    {
        $conversationPlan = DB::selectOne(
            'EXPLAIN SELECT id FROM conversations WHERE tenant_id = 1 AND contact_id = 1 AND status = ? ORDER BY last_message_at DESC LIMIT 20',
            ['open']
        );
        $leadPlan = DB::selectOne(
            'EXPLAIN SELECT id FROM crm_leads WHERE tenant_id = 1 AND contact_id = 1 AND stage_id = 1 LIMIT 20'
        );
        $activityPlan = DB::selectOne(
            'EXPLAIN SELECT id FROM crm_activities WHERE tenant_id = 1 AND due_at >= NOW() AND status = ? LIMIT 20',
            ['open']
        );

        $this->assertNotNull($conversationPlan);
        $this->assertNotNull($leadPlan);
        $this->assertNotNull($activityPlan);

        $this->assertNotSame('', (string) ($conversationPlan->possible_keys ?? ''));
        $this->assertNotSame('', (string) ($leadPlan->possible_keys ?? ''));
        $this->assertNotSame('', (string) ($activityPlan->possible_keys ?? ''));
    }

    private function assertIndexExists(string $table, string $indexName): void
    {
        $database = DB::getDatabaseName();
        $row = DB::selectOne(
            'SELECT COUNT(1) AS aggregate
             FROM information_schema.statistics
             WHERE table_schema = ?
               AND table_name = ?
               AND index_name = ?',
            [$database, $table, $indexName]
        );

        $this->assertGreaterThan(
            0,
            (int) ($row->aggregate ?? 0),
            "Expected index {$indexName} on {$table}"
        );
    }
}

