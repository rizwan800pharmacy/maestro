<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('conversation_assignment_logs', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('conversation_id');
            $t->unsignedBigInteger('from_agent_id')->nullable();
            $t->unsignedBigInteger('to_agent_id')->nullable();
            $t->unsignedBigInteger('department_id')->nullable();
            $t->string('reason', 64); // initial | manual | no_reply_timeout | overflow | …
            $t->json('meta')->nullable();
            $t->timestamps();
            $t->index(['conversation_id', 'created_at']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('conversation_assignment_logs');
    }
};