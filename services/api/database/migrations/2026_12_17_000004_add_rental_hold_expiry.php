<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('car_rentals', function (Blueprint $table) {
            // Existing requests remain unchanged until staff decide how to handle them.
            $table->timestampTz('hold_expires_at')->nullable();
            $table->index(['status', 'hold_expires_at']);
        });
    }
    public function down(): void {
        Schema::table('car_rentals', function (Blueprint $table) {
            $table->dropIndex(['status', 'hold_expires_at']);
            $table->dropColumn('hold_expires_at');
        });
    }
};
