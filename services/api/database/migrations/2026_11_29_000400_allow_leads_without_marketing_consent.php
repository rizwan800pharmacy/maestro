<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('crm_leads', function (Blueprint $table): void {
            $table->text('consent_text')->nullable()->change();
            $table->timestampTz('consented_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('crm_leads')->whereNull('consented_at')->orWhereNull('consent_text')->exists()) {
            throw new RuntimeException('Cannot require consent while leads without consent exist.');
        }
        Schema::table('crm_leads', function (Blueprint $table): void {
            $table->text('consent_text')->nullable(false)->change();
            $table->timestampTz('consented_at')->nullable(false)->change();
        });
    }
};
