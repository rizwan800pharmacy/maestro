<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('warehouses', function (Blueprint $table): void {
            $table->boolean('installments_enabled')->default(false);
            $table->unsignedSmallInteger('max_installments')->default(1);
            $table->decimal('minimum_deposit_percent', 5, 2)->default(100);
        });
        Schema::table('bookings', function (Blueprint $table): void {
            $table->boolean('installments_requested')->default(false);
            $table->unsignedSmallInteger('installment_count')->default(1);
            $table->decimal('amount_paid', 14, 2)->default(0);
        });
        DB::statement("UPDATE bookings SET amount_paid = COALESCE((SELECT SUM(amount) FROM payment_intents WHERE payment_intents.booking_id = bookings.id AND payment_intents.status = 'succeeded'), 0)");
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['installments_requested', 'installment_count', 'amount_paid']));
        Schema::table('warehouses', fn (Blueprint $table) => $table->dropColumn(['installments_enabled', 'max_installments', 'minimum_deposit_percent']));
    }
};
