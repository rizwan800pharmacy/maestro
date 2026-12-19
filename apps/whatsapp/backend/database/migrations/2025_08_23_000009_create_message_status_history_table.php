<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('message_status_history', function (Blueprint $t) {
            $t->id();
            $t->foreignUlid('message_id')->constrained('messages')->cascadeOnDelete();
            $t->enum('status', ['sent','delivered','read','failed']);
            $t->timestamp('at');
            $t->json('payload')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('message_status_history'); }
};
