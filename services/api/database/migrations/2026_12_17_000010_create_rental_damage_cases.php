<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void { Schema::create('rental_damage_cases',function(Blueprint $table){
  $table->id();$table->string('public_id',26)->unique();$table->foreignId('car_rental_id')->unique()->constrained('car_rentals')->restrictOnDelete();
  $table->text('description');$table->string('status',20)->default('open');$table->text('resolution')->nullable();
  $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();$table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
  $table->timestampTz('resolved_at')->nullable();$table->timestamps();$table->index(['status','created_at']);
 }); }
 public function down():void { Schema::dropIfExists('rental_damage_cases'); }
};
