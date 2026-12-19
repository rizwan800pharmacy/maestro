<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('automation_workflow_runs', fn (Blueprint $table) => $table->string('external_key', 190)->nullable()->unique());
    }

    public function down(): void
    {
        Schema::table('automation_workflow_runs', function (Blueprint $table): void {
            $table->dropUnique(['external_key']);
            $table->dropColumn('external_key');
        });
    }
};
