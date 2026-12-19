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
        if (Schema::hasTable('message_pins')) {
            return;
        }

        Schema::create('message_pins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->ulid('message_id');
            $table->timestamps();

            $table->foreign('user_id', 'message_pins_user_id_foreign')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
            $table->foreign('message_id', 'message_pins_message_id_foreign')
                ->references('id')
                ->on('messages')
                ->cascadeOnDelete();
            $table->index(['user_id', 'message_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('message_pins');
    }
};
