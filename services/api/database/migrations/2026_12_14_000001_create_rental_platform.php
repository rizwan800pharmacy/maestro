<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('rental_vehicles', function(Blueprint $t) {
   $t->id(); $t->string('public_id',26)->unique(); $t->string('reference')->unique(); $t->string('name'); $t->string('brand'); $t->unsignedSmallInteger('year'); $t->string('category'); $t->string('branch'); $t->string('plate')->unique(); $t->string('color'); $t->unsignedTinyInteger('seats'); $t->unsignedTinyInteger('bags')->default(2); $t->string('transmission')->default('Automatic'); $t->string('fuel')->default('Petrol'); $t->decimal('daily_rate',10,2); $t->decimal('weekly_rate',10,2); $t->decimal('monthly_rate',10,2); $t->decimal('deposit',10,2)->default(1000); $t->unsignedInteger('daily_km')->default(250); $t->unsignedInteger('odometer')->default(0); $t->string('status')->default('available'); $t->string('image_url'); $t->text('description')->nullable(); $t->json('features')->nullable(); $t->timestamps();
  });
  Schema::create('rental_customers', function(Blueprint $t) {
   $t->id(); $t->string('public_id',26)->unique(); $t->string('name'); $t->string('email')->nullable(); $t->string('phone')->index(); $t->string('nationality')->nullable(); $t->string('license_number')->nullable(); $t->date('license_expires_at')->nullable(); $t->string('type')->default('resident'); $t->string('verification_status')->default('pending'); $t->timestamps();
  });
  Schema::create('car_rentals', function(Blueprint $t) {
   $t->id(); $t->string('public_id',26)->unique(); $t->string('reference')->unique(); $t->foreignId('rental_vehicle_id')->constrained(); $t->foreignId('rental_customer_id')->constrained(); $t->date('pickup_date'); $t->date('return_date'); $t->string('pickup_location'); $t->string('return_location'); $t->string('status')->default('requested'); $t->string('source')->default('website'); $t->string('rate_period')->default('daily'); $t->decimal('rate',10,2); $t->decimal('subtotal',10,2); $t->decimal('tax_amount',10,2); $t->decimal('total_amount',10,2); $t->decimal('deposit',10,2); $t->string('payment_status')->default('unpaid'); $t->text('notes')->nullable(); $t->json('attribution')->nullable(); $t->timestamps(); $t->index(['rental_vehicle_id','pickup_date','return_date']);
  });
 }
 public function down(): void { Schema::dropIfExists('car_rentals'); Schema::dropIfExists('rental_customers'); Schema::dropIfExists('rental_vehicles'); }
};
