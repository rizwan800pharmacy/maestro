<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('speaks_arabic')->default(false));
        Schema::table('conversations', function (Blueprint $table): void {
            $table->string('conversation_language', 2)->nullable();
            $table->boolean('awaiting_language')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('speaks_arabic'));
        Schema::table('conversations', fn (Blueprint $table) => $table->dropColumn(['conversation_language', 'awaiting_language']));
    }
};
