<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function indexExists(string $table, string $indexName): bool
    {
        $db = DB::getDatabaseName();
        $row = DB::selectOne(
            'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
            [$db, $table, $indexName]
        );

        return (bool) $row;
    }

    private function foreignKeyRelationExists(string $table, string $column, string $refTable, string $refColumn): bool
    {
        $db = DB::getDatabaseName();
        $row = DB::selectOne(
            'SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ?
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
               AND REFERENCED_TABLE_NAME = ?
               AND REFERENCED_COLUMN_NAME = ?
             LIMIT 1',
            [$db, $table, $column, $refTable, $refColumn]
        );

        return (bool) $row;
    }

    public function up(): void
    {
        if (Schema::hasTable('conversation_tags') && !$this->indexExists('conversation_tags', 'enabled')) {
            DB::statement('ALTER TABLE conversation_tags ADD INDEX enabled (enabled)');
        }

        if (Schema::hasTable('conversation_pins') && !$this->indexExists('conversation_pins', 'conversation_pins_user_id_index')) {
            DB::statement('ALTER TABLE conversation_pins ADD INDEX conversation_pins_user_id_index (user_id)');
        }
        if (Schema::hasTable('conversation_pins') && !$this->indexExists('conversation_pins', 'conversation_pins_user_convo_expires_index')) {
            DB::statement('ALTER TABLE conversation_pins ADD INDEX conversation_pins_user_convo_expires_index (user_id, conversation_id, expires_at)');
        }

        if (Schema::hasTable('message_pins') && !$this->indexExists('message_pins', 'message_pins_user_id_index')) {
            DB::statement('ALTER TABLE message_pins ADD INDEX message_pins_user_id_index (user_id)');
        }
        if (Schema::hasTable('message_pins') && !$this->indexExists('message_pins', 'message_pins_user_msg_expires_index')) {
            DB::statement('ALTER TABLE message_pins ADD INDEX message_pins_user_msg_expires_index (user_id, message_id, expires_at)');
        }

        if (Schema::hasTable('messages') && !$this->indexExists('messages', 'idx_messages_notification')) {
            DB::statement('ALTER TABLE messages ADD INDEX idx_messages_notification (conversation_id, direction, notified)');
        }
        if (Schema::hasTable('messages') && !$this->indexExists('messages', 'idx_messages_whatsapp_timestamp')) {
            DB::statement('ALTER TABLE messages ADD INDEX idx_messages_whatsapp_timestamp (whatsapp_timestamp)');
        }

        if (Schema::hasTable('users') && !$this->indexExists('users', 'users_mode_index')) {
            DB::statement('ALTER TABLE users ADD INDEX users_mode_index (mode)');
        }

        if (Schema::hasTable('conversations')) {
            if (!$this->indexExists('conversations', 'conversations_resolved_from_dept_id_foreign')) {
                DB::statement('ALTER TABLE conversations ADD INDEX conversations_resolved_from_dept_id_foreign (resolved_from_dept_id)');
            }

            if (!$this->foreignKeyRelationExists('conversations', 'resolved_from_dept_id', 'departments', 'id')) {
                DB::statement(
                    'ALTER TABLE conversations
                     ADD CONSTRAINT conversations_resolved_from_dept_id_foreign
                     FOREIGN KEY (resolved_from_dept_id) REFERENCES departments(id)
                     ON DELETE SET NULL'
                );
            }
        }
    }

    public function down(): void
    {
        // No-op to avoid destructive index/FK drops in shared dev environments.
    }
};
