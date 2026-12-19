<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->timestampTz('admin_approved_at')->nullable();
            $table->foreignId('admin_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('payment_approved_at')->nullable();
            $table->foreignId('payment_approved_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropForeign(['admin_approved_by']);
            $table->dropForeign(['payment_approved_by']);
            $table->dropColumn(['admin_approved_at', 'admin_approved_by', 'payment_approved_at', 'payment_approved_by']);
        });
    }
};
