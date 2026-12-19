<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_outbox', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('event_name', 160);
            $table->unsignedSmallInteger('event_version')->default(1);
            $table->string('aggregate_type', 100);
            $table->string('aggregate_id', 64);
            $table->jsonb('payload');
            $table->string('deduplication_key', 190)->unique();
            $table->timestampTz('occurred_at');
            $table->timestampTz('available_at');
            $table->timestampTz('processed_at')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->index(['processed_at', 'available_at']);
            $table->index(['aggregate_type', 'aggregate_id']);
        });
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 120);
            $table->string('resource_type', 100);
            $table->string('resource_id', 64)->nullable();
            $table->jsonb('before')->nullable();
            $table->jsonb('after')->nullable();
            $table->string('request_id', 64)->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['resource_type', 'resource_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('event_outbox');
    }
};
