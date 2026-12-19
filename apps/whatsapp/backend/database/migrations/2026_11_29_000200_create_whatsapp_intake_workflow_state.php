<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('whatsapp_intake_workflow_states', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('conversation_id');
            $table->string('workflow_slug');
            $table->json('state');
            $table->timestamps();
            $table->unique(['tenant_id', 'conversation_id', 'workflow_slug'], 'wa_intake_state_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_intake_workflow_states');
    }
};
