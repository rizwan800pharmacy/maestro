<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            // int flag (0 = not awaiting, >0 could be dept id or just "true")
            if (! Schema::hasColumn('conversations', 'awaiting_dept')) {
                $table->unsignedInteger('awaiting_dept')
                      ->default(0)
                      ->after('assigned_to');
            }

            // timestamp when last menu was sent
            if (! Schema::hasColumn('conversations', 'last_menu_sent_at')) {
                $table->timestamp('last_menu_sent_at')
                      ->nullable()
                      ->after('awaiting_dept');
            }
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn(['awaiting_dept', 'last_menu_sent_at']);
        });
    }
};
