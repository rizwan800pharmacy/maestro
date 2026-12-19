<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('conversation_pins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('conversation_id');
            $table->timestamps();

            $table->foreign('user_id', 'conversation_pins_user_id_foreign')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
            $table->foreign('conversation_id', 'conversation_pins_conversation_id_foreign')
                ->references('id')
                ->on('conversations')
                ->cascadeOnDelete();
            $table->index(['user_id', 'conversation_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conversation_pins');
    }
};
