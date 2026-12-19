<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('warehouses', function (Blueprint $table): void {
            $table->text('supplier_terms')->nullable();
        });
        Schema::table('bookings', function (Blueprint $table): void {
            $table->text('terms_snapshot')->nullable();
            $table->timestampTz('customer_terms_accepted_at')->nullable();
            $table->foreignId('customer_terms_accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('supplier_terms_accepted_at')->nullable();
            $table->foreignId('supplier_terms_accepted_by')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::table('supplier_documents', function (Blueprint $table): void {
            $table->string('visibility', 20)->default('public');
        });
    }

    public function down(): void
    {
        Schema::table('supplier_documents', fn (Blueprint $table) => $table->dropColumn('visibility'));
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropForeign(['customer_terms_accepted_by']);
            $table->dropForeign(['supplier_terms_accepted_by']);
            $table->dropColumn(['terms_snapshot', 'customer_terms_accepted_at', 'customer_terms_accepted_by', 'supplier_terms_accepted_at', 'supplier_terms_accepted_by']);
        });
        Schema::table('warehouses', fn (Blueprint $table) => $table->dropColumn('supplier_terms'));
    }
};
