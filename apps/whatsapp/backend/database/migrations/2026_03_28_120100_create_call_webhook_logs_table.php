<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('call_webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('provider', 32)->default('aircall');
            $table->string('event_key', 191)->nullable();
            $table->json('headers_json')->nullable();
            $table->json('payload_json');
            $table->char('payload_hash', 64);
            $table->timestamp('received_at')->useCurrent();
            $table->timestamp('processed_at')->nullable();
            $table->string('process_status', 32)->default('received');
            $table->text('process_error')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'provider', 'received_at'], 'call_webhook_logs_tenant_provider_received_idx');
            $table->unique(['tenant_id', 'provider', 'payload_hash'], 'call_webhook_logs_tenant_provider_hash_uniq');
            $table->index(['provider', 'event_key'], 'call_webhook_logs_provider_event_idx');
            $table->index(['process_status', 'received_at'], 'call_webhook_logs_status_received_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_webhook_logs');
    }
};

