<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('warehouse_availability', function (Blueprint $table): void {
            $table->decimal('rate_override', 12, 2)->nullable()->after('available_capacity_sqm');
            $table->string('rate_period_override', 30)->nullable()->after('rate_override');
            $table->boolean('is_blocked')->default(false)->after('rate_period_override');
            $table->string('notes', 500)->nullable()->after('is_blocked');
        });
    }

    public function down(): void
    {
        Schema::table('warehouse_availability', function (Blueprint $table): void {
            $table->dropColumn(['rate_override', 'rate_period_override', 'is_blocked', 'notes']);
        });
    }
};
