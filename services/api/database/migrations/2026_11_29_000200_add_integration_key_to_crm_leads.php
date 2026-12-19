<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('crm_leads', fn (Blueprint $table) => $table->string('integration_key', 190)->nullable()->unique());
    }

    public function down(): void
    {
        Schema::table('crm_leads', function (Blueprint $table): void {
            $table->dropUnique(['integration_key']);
            $table->dropColumn('integration_key');
        });
    }
};
