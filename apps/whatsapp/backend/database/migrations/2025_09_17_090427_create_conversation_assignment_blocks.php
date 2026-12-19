<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('conversation_assignment_blocks', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('conversation_id');
            $t->unsignedBigInteger('agent_id');
            $t->dateTime('blocked_until');
            $t->timestamps();
            $t->unique(['conversation_id', 'agent_id']);
            $t->index('blocked_until');
        });
    }
    public function down(): void {
        Schema::dropIfExists('conversation_assignment_blocks');
    }
};
