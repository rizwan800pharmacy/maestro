<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('conversation_participants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->enum('role', ['owner','follower'])->default('follower');
            $t->timestamp('joined_at')->nullable();
            $t->timestamps();

            $t->unique(['conversation_id','user_id']);
            $t->index(['role']);
        });
    }
    public function down(): void { Schema::dropIfExists('conversation_participants'); }
};
