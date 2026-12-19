<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('call_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('conversation_id')->nullable();
            $table->unsignedBigInteger('contact_id')->nullable();
            $table->unsignedBigInteger('agent_id')->nullable();

            $table->string('provider', 32)->default('aircall');
            $table->string('provider_call_id', 128);
            $table->string('direction', 16)->nullable();
            $table->string('status', 32)->nullable();
            $table->string('from_number', 40)->nullable();
            $table->string('to_number', 40)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('hangup_reason', 120)->nullable();
            $table->string('disposition', 120)->nullable();

            $table->string('recording_id', 128)->nullable();
            $table->string('recording_url', 2048)->nullable();
            $table->string('recording_status', 64)->nullable();
            $table->unsignedInteger('recording_duration_seconds')->nullable();

            $table->json('meta_json')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'provider', 'provider_call_id'], 'call_records_tenant_provider_callid_uniq');
            $table->index(['tenant_id', 'status', 'created_at'], 'call_records_tenant_status_created_idx');
            $table->index(['tenant_id', 'contact_id', 'created_at'], 'call_records_tenant_contact_created_idx');
            $table->index(['tenant_id', 'agent_id', 'created_at'], 'call_records_tenant_agent_created_idx');
            $table->index(['tenant_id', 'conversation_id', 'created_at'], 'call_records_tenant_conversation_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_records');
    }
};

