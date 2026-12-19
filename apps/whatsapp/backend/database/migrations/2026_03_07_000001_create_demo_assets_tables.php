<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('demo_vehicles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->string('phone_e164', 32)->index();
            $table->string('plate_number', 32)->index();
            $table->unsignedInteger('speed_kmh')->default(0);
            $table->string('location_text', 255)->nullable();
            $table->timestamp('last_signal_at')->nullable();
            $table->string('status', 32)->default('moving');
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('demo_shipments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->string('phone_e164', 32)->index();
            $table->string('tracking_no', 64)->index();
            $table->string('status', 64)->default('in_transit');
            $table->string('last_location', 255)->nullable();
            $table->timestamp('last_update_at')->nullable();
            $table->timestamp('eta_at')->nullable();
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_shipments');
        Schema::dropIfExists('demo_vehicles');
    }
};
