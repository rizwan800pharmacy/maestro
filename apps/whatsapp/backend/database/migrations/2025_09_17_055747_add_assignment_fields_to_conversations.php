<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('conversations', function (Blueprint $t) {
            if (!Schema::hasColumn('conversations', 'assigned_at')) {
                $t->dateTime('assigned_at')->nullable();
            }
            if (!Schema::hasColumn('conversations', 'last_agent_reply_at')) {
                $t->dateTime('last_agent_reply_at')->nullable();
            }
        });
    }
    public function down(): void {
        Schema::table('conversations', function (Blueprint $t) {
            if (Schema::hasColumn('conversations', 'last_agent_reply_at')) $t->dropColumn('last_agent_reply_at');
            if (Schema::hasColumn('conversations', 'assigned_at')) $t->dropColumn('assigned_at');
        });
    }
};