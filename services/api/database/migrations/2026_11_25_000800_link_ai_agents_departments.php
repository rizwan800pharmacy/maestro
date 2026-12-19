<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ai_agents', function (Blueprint $table): void {
            $table->json('department_keys')->nullable()->after('tool_config');
        });
        Schema::table('ai_knowledge_sources', function (Blueprint $table): void {
            $table->json('agent_ids')->nullable()->after('metadata');
        });
    }

    public function down(): void
    {
        Schema::table('ai_knowledge_sources', fn (Blueprint $table) => $table->dropColumn('agent_ids'));
        Schema::table('ai_agents', fn (Blueprint $table) => $table->dropColumn('department_keys'));
    }
};
