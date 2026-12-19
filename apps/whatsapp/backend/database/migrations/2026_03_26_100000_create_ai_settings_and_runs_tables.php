<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->boolean('enabled')->default(false);
            $table->string('provider', 40)->default('internal');
            $table->string('model', 120)->default('internal-default');
            $table->string('endpoint_url', 2048)->nullable();
            $table->text('api_key_enc')->nullable();
            $table->decimal('confidence_threshold', 5, 2)->default(0.70);
            $table->boolean('handoff_on_low_confidence')->default(true);
            $table->unsignedTinyInteger('max_auto_replies')->default(2);
            $table->text('system_prompt')->nullable();
            $table->text('business_context')->nullable();
            $table->json('allowed_topics')->nullable();
            $table->json('blocked_topics')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique('tenant_id');
            $table->index(['tenant_id', 'enabled']);
            $table->foreign('tenant_id')->references('id')->on('saas_tenants')->cascadeOnDelete();
        });

        Schema::create('ai_runs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('conversation_id')->nullable();
            $table->unsignedBigInteger('contact_id')->nullable();
            $table->string('provider', 40)->default('internal');
            $table->string('model', 120)->nullable();
            $table->string('task', 50)->default('bot_reply');
            $table->string('status', 20)->default('success'); // success|handoff|failed
            $table->decimal('confidence', 5, 2)->nullable();
            $table->text('input_text')->nullable();
            $table->text('output_text')->nullable();
            $table->string('handoff_reason', 255)->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'task', 'status', 'created_at']);
            $table->index(['tenant_id', 'conversation_id', 'created_at']);
            $table->foreign('tenant_id')->references('id')->on('saas_tenants')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_runs');
        Schema::dropIfExists('ai_settings');
    }
};

