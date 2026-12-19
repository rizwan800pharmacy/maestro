<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_documents', function (Blueprint $table): void {
            $table->timestampTz('last_expiry_reminder_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('supplier_documents', function (Blueprint $table): void {
            $table->dropColumn('last_expiry_reminder_at');
        });
    }
};
