<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->string('actor_type', 50)->default('system'); // 'user' or 'system'
            $t->unsignedBigInteger('actor_id')->nullable();
            $t->string('event', 64);
            $t->foreignId('conversation_id')->nullable()->constrained()->nullOnDelete();

            // 🔧 make this a ULID FK to messages.id
            $t->foreignUlid('message_id')->nullable()->constrained('messages')->nullOnDelete();

            $t->json('from_value')->nullable();
            $t->json('to_value')->nullable();
            $t->text('note')->nullable();
            $t->timestamp('created_at')->useCurrent();

            $t->index(['event','created_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('audit_logs'); }
};
