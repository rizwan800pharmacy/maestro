<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $defaultTenant = DB::table('saas_tenants')->where('slug', 'default')->first();
        if (!$defaultTenant) {
            $tenantId = DB::table('saas_tenants')->insertGetId([
                'slug' => 'default',
                'name' => 'Default Tenant',
                'status' => 'active',
                'is_default' => 1,
                'timezone' => 'Asia/Dubai',
                'locale' => 'en',
                'db_mode' => 'shared',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $tenantId = $defaultTenant->id;
            DB::table('saas_tenants')
                ->where('id', $tenantId)
                ->update(['is_default' => 1, 'updated_at' => $now]);
        }

        $tables = [
            'users',
            'contacts',
            'contact_notes',
            'contact_opt_ins',
            'conversations',
            'messages',
            'media',
            'conversation_assignment_blocks',
            'conversation_assignment_logs',
            'conversation_participants',
            'conversation_pins',
            'conversation_tags',
            'message_pins',
            'departments',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'tenant_id')) {
                DB::table($table)->whereNull('tenant_id')->update(['tenant_id' => $tenantId]);
            }
        }
    }

    public function down(): void
    {
        // Intentionally no-op. Backfilled tenant_id values should not be reverted.
    }
};
