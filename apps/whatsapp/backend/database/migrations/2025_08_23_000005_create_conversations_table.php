<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('conversations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $t->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->enum('status', ['open','pending','waiting_customer','closed'])->default('open');
            $t->enum('priority', ['low','normal','high','urgent'])->default('normal');
            $t->unsignedSmallInteger('unread_count')->default(0);
            $t->timestamp('last_message_at')->nullable();
            $t->timestamp('last_customer_message_at')->nullable();
            $t->timestamp('session_expires_at')->nullable();
            $t->timestamp('sla_due_at')->nullable();
            $t->timestamps();

            $t->index(['assigned_to','status']);
            $t->index(['department_id']);
            $t->index(['last_customer_message_at']);
            $t->index(['session_expires_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('conversations'); }
};
