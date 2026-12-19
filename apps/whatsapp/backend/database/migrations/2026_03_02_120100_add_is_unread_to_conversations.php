<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            if (!Schema::hasColumn('conversations', 'is_unread')) {
                $table->boolean('is_unread')->default(false)->after('unread_count');
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('conversations', 'is_unread')) {
            Schema::table('conversations', function (Blueprint $table) {
                $table->dropColumn('is_unread');
            });
        }
    }
};
