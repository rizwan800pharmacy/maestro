<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capacity_holds', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->decimal('capacity_sqm', 14, 2);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 24)->default('active');
            $table->timestampTz('expires_at');
            $table->timestampTz('allocated_at')->nullable();
            $table->timestampTz('released_at')->nullable();
            $table->timestamps();
            $table->index(['warehouse_id', 'status', 'start_date', 'end_date']);
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capacity_holds');
    }
};
