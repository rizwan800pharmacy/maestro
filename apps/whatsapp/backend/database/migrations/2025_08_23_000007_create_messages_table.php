<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('messages', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $t->enum('direction', ['in','out']);
            $t->string('wamid', 64)->nullable()->unique();
            $t->enum('type', [
                'text','image','video','audio','document',
                'interactive','location','contact','template','system'
            ]);
            $t->longText('body')->nullable();
            $t->json('metadata')->nullable();

            // template fields (outbound)
            $t->string('template_name')->nullable();
            $t->char('template_language', 5)->nullable();
            $t->json('template_components')->nullable();

            // delivery / status
            $t->enum('send_status', ['queued','sent','delivered','read','failed'])->default('queued');
            $t->string('error_code', 64)->nullable();
            $t->text('error_message')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();

            $t->index(['conversation_id','created_at']);
            $t->index(['send_status']);
        });
    }
    public function down(): void { Schema::dropIfExists('messages'); }
};
