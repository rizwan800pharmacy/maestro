<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ai_providers', function (Blueprint $table): void {
            $table->boolean('is_default')->default(false)->after('status');
        });
        Schema::table('ai_agents', function (Blueprint $table): void {
            $table->string('model')->nullable()->after('ai_provider_id');
        });
    }
    public function down(): void
    {
        Schema::table('ai_agents', fn (Blueprint $table) => $table->dropColumn('model'));
        Schema::table('ai_providers', fn (Blueprint $table) => $table->dropColumn('is_default'));
    }
};
