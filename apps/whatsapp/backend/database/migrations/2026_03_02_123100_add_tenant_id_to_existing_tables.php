<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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

        foreach ($tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'tenant_id')) {
                    $table->unsignedBigInteger('tenant_id')->nullable()->after('id');
                }
            });

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'tenant_id')) {
                    $indexName = $tableName . '_tenant_id_index';
                    $table->index('tenant_id', $indexName);
                }
            });
        }
    }

    public function down(): void
    {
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

        foreach ($tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $indexName = $tableName . '_tenant_id_index';
                if (Schema::hasColumn($tableName, 'tenant_id')) {
                    $table->dropIndex($indexName);
                    $table->dropColumn('tenant_id');
                }
            });
        }
    }
};
