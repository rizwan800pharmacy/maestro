<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('in_app_notifications', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event_name', 160);
            $table->string('title');
            $table->text('body');
            $table->string('deep_link')->nullable();
            $table->jsonb('data')->default('{}');
            $table->timestampTz('read_at')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at', 'created_at']);
        });

        $now = now();
        DB::table('permissions')->insert(['key' => 'notifications.manage', 'name' => 'Manage notifications', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('role_permissions')->insert(['role_key' => 'platform_admin', 'permission_key' => 'notifications.manage']);
        foreach (['email', 'in_app'] as $channel) {
            DB::table('notification_templates')->insert([
                'key' => 'transactional.default', 'channel' => $channel, 'locale' => 'en', 'version' => 1, 'status' => 'published',
                'subject' => $channel === 'email' ? 'LOGISTI update: {{event_name}}' : null,
                'body' => 'There is a new update for {{reference}}. Current status: {{status}}.',
                'variables' => json_encode(['event_name', 'reference', 'status']), 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('role_permissions')->where('permission_key', 'notifications.manage')->delete();
        DB::table('permissions')->where('key', 'notifications.manage')->delete();
        DB::table('notification_templates')->where('key', 'transactional.default')->delete();
        Schema::dropIfExists('in_app_notifications');
    }
};
