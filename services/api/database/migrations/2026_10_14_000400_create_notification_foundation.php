<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 120);
            $table->string('channel', 24);
            $table->string('locale', 10);
            $table->unsignedInteger('version');
            $table->string('status', 24)->default('draft');
            $table->string('subject')->nullable();
            $table->text('body');
            $table->jsonb('variables')->default('[]');
            $table->timestamps();
            $table->unique(['key', 'channel', 'locale', 'version']);
        });
        Schema::create('device_installations', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 16);
            $table->text('push_token');
            $table->string('token_hash', 64)->unique();
            $table->string('locale', 10)->default('en');
            $table->string('timezone', 64)->default('Asia/Dubai');
            $table->string('app_version', 32)->nullable();
            $table->timestampTz('last_seen_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->timestamps();
        });
        Schema::create('notification_deliveries', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_name', 160);
            $table->string('channel', 24);
            $table->string('recipient');
            $table->string('status', 24)->default('pending');
            $table->string('deduplication_key', 190)->unique();
            $table->string('provider', 64)->nullable();
            $table->string('provider_reference', 190)->nullable()->index();
            $table->jsonb('content_snapshot');
            $table->timestampTz('scheduled_at')->nullable();
            $table->timestampTz('sent_at')->nullable();
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampTz('read_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('device_installations');
        Schema::dropIfExists('notification_templates');
    }
};
