<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integ_webhook_ingests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('provider', 32);
            $table->string('message_id', 128)->nullable();
            $table->json('payload_json');
            $table->char('payload_hash', 64);
            $table->timestamp('received_at')->useCurrent();

            $table->index(['tenant_id', 'provider', 'received_at'], 'integ_webhook_ingests_tenant_provider_received_idx');
            $table->unique(['tenant_id', 'provider', 'payload_hash'], 'integ_webhook_ingests_tenant_provider_hash_uniq');
            $table->index(['provider', 'message_id'], 'integ_webhook_ingests_provider_message_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integ_webhook_ingests');
    }
};

